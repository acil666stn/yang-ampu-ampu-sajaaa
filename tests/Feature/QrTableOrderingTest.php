<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\QrTable;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class QrTableOrderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_invalid_and_inactive_tokens_show_a_clear_message(): void
    {
        $table = QrTable::create([
            'table_number' => 'Meja 7',
            'token' => str_repeat('a', 48),
            'is_active' => true,
        ]);

        $this->withSession(['locale' => 'id'])
            ->get('/meja/'.str_repeat('z', 48))
            ->assertNotFound()
            ->assertSee('Kode QR tidak ditemukan');

        $table->update(['is_active' => false]);
        $this->withSession(['locale' => 'id'])
            ->get(route('qr.table', $table->token))
            ->assertNotFound()
            ->assertSee('Meja ini sedang nonaktif');
    }

    public function test_token_regeneration_invalidates_the_previous_qr(): void
    {
        $admin = $this->createUser('admin');
        $table = QrTable::create([
            'table_number' => 'Meja 3',
            'token' => 'old-token-123',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get(route('admin.tables'))->assertOk()->assertSee('old-token-123');
        $this->actingAs($admin)->post(route('admin.tables.token', $table))->assertRedirect(route('admin.tables'));

        $this->get('/meja/old-token-123')->assertNotFound();
        $this->get(route('qr.table', $table->fresh()->token))->assertOk()->assertSee('Meja 3');
    }

    public function test_customer_menu_is_standalone_and_hides_unavailable_products(): void
    {
        $categoryId = $this->createCategory();
        $this->createProduct($categoryId, 'Kopi Susu', 5, 15000);
        $this->createProduct($categoryId, 'Americano', 0, 18000);
        $this->createProduct($categoryId, 'Hidden Brew', 4, 20000, false);
        $table = $this->createTable('Meja 1');

        $this->withSession(['locale' => 'id'])
            ->get(route('qr.table', $table->token))
            ->assertOk()
            ->assertSee('AmpuCoffe')
            ->assertSee('Meja 1')
            ->assertSee('Kopi Susu')
            ->assertSee('Rp 15.000')
            ->assertDontSee('Americano')
            ->assertDontSee('Hidden Brew')
            ->assertDontSee('Promo')
            ->assertDontSee('Kontak')
            ->assertDontSee('Masuk')
            ->assertDontSee('Kasir POS');

        $this->get(route('qr.table', ['token' => $table->token, 'q' => 'Kopi']))
            ->assertOk()
            ->assertSee('Kopi Susu');
    }

    public function test_checkout_uses_server_prices_updates_stock_and_blocks_duplicates(): void
    {
        $categoryId = $this->createCategory();
        $productId = $this->createProduct($categoryId, 'Kopi Susu', 4, 15000);
        $table = $this->createTable('Meja 2');

        $this->post(route('qr.cart.add', $table->token), [
            'product_id' => $productId,
            'quantity' => 2,
            'note' => 'Es sedikit',
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('cart.total', 30000);

        $this->post(route('qr.cart.update', [$table->token, 0]), [
            'quantity' => 3,
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('cart.total', 45000);

        $this->post(route('qr.cart.note', [$table->token, 0]), [
            'note' => 'Tanpa gula',
        ], ['Accept' => 'application/json'])->assertOk();

        $this->post(route('qr.cart.update', [$table->token, 0]), [
            'quantity' => 5,
        ], ['Accept' => 'application/json'])->assertStatus(422);

        $checkout = $this->get(route('qr.checkout', $table->token));
        $checkout->assertOk()->assertSee('Tanpa gula')->assertSee('Rp 45.000');

        $key = (string) session('qr_checkout_key.'.$table->token);
        $payload = [
            'customer_name' => 'Budi',
            'payment_method' => 'qris',
            'idempotency_key' => $key,
        ];

        $response = $this->post(route('qr.orders.store', $table->token), $payload);
        $order = Order::query()->where('order_type', 'qr_table')->firstOrFail();
        $response->assertRedirect(route('qr.status', [
            'token' => $table->token,
            'orderNumber' => $order->order_number,
            't' => $order->status_token,
        ]));

        $this->assertSame(45000.0, (float) $order->total_amount);
        $this->assertSame('Meja 2', $order->table_number);
        $this->assertSame('pending', $order->status);
        $this->assertSame('Tanpa gula', $order->items->first()->notes);
        $this->assertSame(3, $order->items->first()->quantity);
        $this->assertEquals(1, DB::table('products')->where('id', $productId)->value('stock_quantity'));
        $this->assertSame('pending', $order->payment->payment_status);
        $this->assertDatabaseCount('orders', 1);

        $this->post(route('qr.orders.store', $table->token), $payload)->assertRedirect();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_status_page_is_private_to_the_order_token_and_polls_updates(): void
    {
        $categoryId = $this->createCategory();
        $productId = $this->createProduct($categoryId, 'Kopi Susu', 5, 15000);
        $table = $this->createTable('Meja 4');

        $this->post(route('qr.cart.add', $table->token), [
            'product_id' => $productId,
            'quantity' => 1,
        ], ['Accept' => 'application/json'])->assertOk();

        $this->post(route('qr.orders.store', $table->token), [
            'customer_name' => 'Siti',
            'payment_method' => 'cash',
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();
        $statusUrl = route('qr.status', [
            'token' => $table->token,
            'orderNumber' => $order->order_number,
            't' => $order->status_token,
        ]);

        $this->get($statusUrl)->assertOk()->assertSee($order->order_number);
        $this->get(route('qr.order-status', [
            'token' => $table->token,
            'orderNumber' => $order->order_number,
            't' => $order->status_token,
        ]))->assertOk()->assertJsonPath('status', 'pending');

        $this->get(route('qr.status', [
            'token' => $table->token,
            'orderNumber' => $order->order_number,
            't' => 'wrong-token',
        ]))->assertForbidden();
        $this->get(route('qr.order-status', [
            'token' => $table->token,
            'orderNumber' => $order->order_number,
            't' => 'wrong-token',
        ]))->assertForbidden();
    }

    public function test_cashier_polling_confirmation_status_and_receipt_work_end_to_end(): void
    {
        $admin = $this->createUser('admin');
        $cashier = $this->createUser('cashier');
        $customer = User::factory()->create();
        $categoryId = $this->createCategory();
        $productId = $this->createProduct($categoryId, 'Matcha', 5, 20000);
        $table = $this->createTable('Meja 9');
        $token = $table->token;

        $this->actingAs($cashier)->get(route('admin.tables'))->assertForbidden();
        $this->actingAs($cashier)->get(route('cashier.qr-orders'))->assertOk();
        $this->get(route('cashier.pos'))
            ->assertOk()
            ->assertSee('data-cashier-qr-notifications', false)
            ->assertSee(route('cashier.qr-orders.poll'), false);
        $this->actingAs($admin)->get(route('cashier.qr-orders'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.tables'))->assertForbidden();

        $this->post(route('qr.cart.add', $token), [
            'product_id' => $productId,
            'quantity' => 1,
            'note' => 'Panas',
        ], ['Accept' => 'application/json'])->assertOk();
        $this->post(route('qr.orders.store', $token), [
            'customer_name' => 'Andi',
            'payment_method' => 'qris',
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();
        $cashier = $this->actingAs($cashier);

        $cashier->get(route('cashier.qr-orders.poll'))
            ->assertOk()
            ->assertJsonPath('orders.0.order_number', $order->order_number)
            ->assertJsonPath('orders.0.table_number', 'Meja 9')
            ->assertJsonPath('orders.0.status', 'pending')
            ->assertJsonPath('orders.0.order_type', 'qr_table')
            ->assertJsonPath('orders.0.payment_status', 'pending');

        $cashier->post(route('cashier.qr-orders.status', $order), ['status' => 'processing'])
            ->assertStatus(302)
            ->assertSessionHas('error');
        $this->assertSame('pending', $order->fresh()->status);

        $cashier->post(route('cashier.qr-orders.payment', $order), [], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('order.status', 'paid');
        $this->assertSame('paid', $order->fresh()->payment->payment_status);
        $cashier->get(route('cashier.qr-orders.poll'))
            ->assertOk()
            ->assertJsonPath('orders.0.payment_status', 'paid');

        $cashier->post(route('cashier.qr-orders.status', $order), ['status' => 'processing'])->assertRedirect();
        $this->assertSame('processing', $order->fresh()->status);
        $cashier->get(route('qr.order-status', [
            'token' => $token,
            'orderNumber' => $order->order_number,
            't' => $order->status_token,
        ]))->assertOk()->assertJsonPath('step', 2);

        $cashier->post(route('cashier.qr-orders.status', $order), ['status' => 'completed'])->assertRedirect();
        $cashier->get(route('cashier.qr-orders.receipt', $order))
            ->assertOk()
            ->assertSee('Meja 9')
            ->assertSee('Panas')
            ->assertSee('window.print()');

        $cashier->get(route('admin.orders'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.qr-orders.receipt', $order))->assertOk();
    }

    public function test_take_away_pos_order_joins_qr_orders_and_sales_reports(): void
    {
        $cashier = $this->createUser('cashier');
        $categoryId = $this->createCategory();
        $productId = $this->createProduct($categoryId, 'Espresso', 5, 18000);

        $this->actingAs($cashier)->post(route('cashier.pos.store'), [
            'customer_name' => 'Pelanggan Take Away',
            'payment_method' => 'cash',
            'order_type' => 'take_away',
            'amount_received' => 20000,
            'items' => [['product_id' => $productId, 'quantity' => 1]],
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame('take_away', $order->order_type);
        $this->assertSame('paid', $order->status);

        $this->actingAs($cashier)->get(route('cashier.qr-orders.poll'))
            ->assertOk()
            ->assertJsonPath('orders.0.order_type', 'take_away');
        $this->actingAs($cashier)->get(route('cashier.qr-orders.receipt', $order))
            ->assertOk()
            ->assertSee('Take away');
        $this->actingAs($cashier)->get(route('cashier.orders'))
            ->assertOk()
            ->assertSee('Pelanggan Take Away');
    }

    public function test_qr_svg_follows_app_url_and_invalid_json_is_rejected(): void
    {
        $admin = $this->createUser('admin');
        config(['app.url' => 'http://192.168.1.55:8000']);
        $table = $this->createTable('Meja 5');

        $this->actingAs($admin)->get(route('admin.tables.qr', $table))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertSee('<svg', false);
        URL::forceRootUrl('http://192.168.1.55:8000');
        $this->assertFalse($table->isLocalAppUrl());
        $this->assertStringContainsString('http://192.168.1.55:8000/meja/'.$table->token, $table->url());

        $this->get(route('qr.order-status', [
            'token' => str_repeat('x', 48),
            'orderNumber' => 'AMP-QR-000000-XXXXXX',
            't' => 'invalid',
        ]), ['Accept' => 'application/json'])
            ->assertNotFound()
            ->assertJsonPath('message', __('ui.qr_invalid_token'));
    }

    private function createUser(string $slug): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $slug],
            ['name' => ucfirst($slug)]
        );

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function createTable(string $number): QrTable
    {
        return QrTable::create([
            'table_number' => $number,
            'token' => bin2hex(random_bytes(24)),
            'is_active' => true,
        ]);
    }

    private function createCategory(): int
    {
        $category = [
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $nameColumn = Schema::hasColumn('categories', 'category_name') ? 'category_name' : 'name';
        $category[$nameColumn] = 'Coffee';
        if (Schema::hasColumn('categories', 'slug')) {
            $category['slug'] = 'coffee';
        }
        if (Schema::hasColumn('categories', 'is_active')) {
            $category['is_active'] = true;
        }

        return DB::table('categories')->insertGetId($category);
    }

    private function createProduct(int $categoryId, string $name, int $stock, int $price, bool $active = true): int
    {
        $nameColumn = Schema::hasColumn('products', 'product_name') ? 'product_name' : 'name';
        $stockColumn = Schema::hasColumn('products', 'stock') ? 'stock' : 'stock_quantity';
        $product = [
            'category_id' => $categoryId,
            $nameColumn => $name,
            $stockColumn => $stock,
            'price' => $price,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('products', 'slug')) {
            $product['slug'] = strtolower(str_replace(' ', '-', $name));
        }
        if (Schema::hasColumn('products', 'status')) {
            $product['status'] = $active ? 'available' : 'unavailable';
        }
        if (Schema::hasColumn('products', 'is_active')) {
            $product['is_active'] = $active;
        }
        if (Schema::hasColumn('products', 'sort_order')) {
            $product['sort_order'] = 1;
        }

        return DB::table('products')->insertGetId($product);
    }
}
