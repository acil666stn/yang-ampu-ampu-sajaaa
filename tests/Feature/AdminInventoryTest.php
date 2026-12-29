<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_open_admin_dashboard_and_inventory(): void
    {
        $customer = User::factory()->create();
        $cashierRole = Role::create(['name' => 'Cashier', 'slug' => 'cashier']);
        $cashier = User::factory()->create(['role_id' => $cashierRole->id]);
        $admin = $this->createAdmin();

        $this->actingAs($customer)->get(route('admin.products'))->assertForbidden();
        $this->actingAs($cashier)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($cashier)->get(route('admin.products'))->assertForbidden();
        $this->actingAs($cashier)->get(route('dashboard'))->assertRedirect(route('cashier.pos'));
        $this->actingAs($cashier)->get(route('cart.index'))->assertForbidden();
        $this->actingAs($cashier)->get(route('checkout.index'))->assertForbidden();
        $this->actingAs($admin)->get('/admin/pos')->assertNotFound();
        $this->actingAs($admin)->get(route('cashier.pos'))->assertForbidden();
        $this->actingAs($customer)->get(route('dashboard'))->assertOk();

        $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get(route('cart.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Manage inventory')
            ->assertSee('Users')
            ->assertDontSee('Profile')
            ->assertDontSee('My Orders');
        $this->actingAs($admin)->get(route('admin.products'))->assertOk();

        $this->actingAs($cashier)->get(route('cashier.pos'))->assertOk();
        $this->actingAs($cashier)->get(route('cashier.orders'))->assertOk();
    }

    public function test_profile_is_available_only_for_admin(): void
    {
        $customer = User::factory()->create();
        $cashier = $this->createCashier();
        $admin = $this->createAdmin();

        $this->actingAs($customer)->get(route('profile.edit'))->assertForbidden();
        $this->actingAs($cashier)->get(route('profile.edit'))->assertForbidden();
        $this->actingAs($admin)->get(route('profile.edit'))->assertOk();
    }

    public function test_admin_can_create_update_and_delete_users(): void
    {
        $admin = $this->createAdmin();
        $cashierRole = Role::create(['name' => 'Cashier', 'slug' => 'cashier']);

        $this->actingAs($admin)->get(route('admin.users'))
            ->assertOk()
            ->assertSee($admin->name);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'New Cashier',
            'username' => 'new_cashier',
            'email' => 'new-cashier@example.com',
            'phone' => '081234567890',
            'role_id' => $cashierRole->id,
            'status' => 'active',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('admin.users'));

        $user = User::where('username', 'new_cashier')->firstOrFail();
        $this->assertSame($cashierRole->id, $user->role_id);

        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Updated Cashier',
            'username' => 'updated_cashier',
            'email' => 'updated-cashier@example.com',
            'phone' => '089876543210',
            'role_id' => $cashierRole->id,
            'status' => 'inactive',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('admin.users'));

        $user->refresh();
        $this->assertSame('Updated Cashier', $user->name);
        $this->assertSame('updated_cashier', $user->username);
        $this->assertSame('inactive', $user->status);

        $this->actingAs($admin)->delete(route('admin.users.delete', $user))
            ->assertRedirect(route('admin.users'));
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_can_create_update_and_delete_inventory(): void
    {
        $admin = $this->createAdmin();
        $categoryId = $this->createCategory();

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $categoryId,
            'name' => 'Latte Special',
            'description' => 'House latte',
            'price' => 14000,
            'stock' => 5,
        ])->assertRedirect();

        $nameColumn = Schema::hasColumn('products', 'product_name') ? 'product_name' : 'name';
        $stockColumn = Schema::hasColumn('products', 'stock') ? 'stock' : 'stock_quantity';
        $product = DB::table('products')->where($nameColumn, 'Latte Special')->first();
        $this->assertNotNull($product);

        $this->actingAs($admin)->put(route('admin.products.update', $product->id), [
            'category_id' => $categoryId,
            'name' => 'Latte Updated',
            'description' => 'Updated latte',
            'price' => 15000,
            'stock' => 0,
        ])->assertRedirect();

        $this->assertSame('Latte Updated', DB::table('products')->where('id', $product->id)->value($nameColumn));
        $this->assertSame(0, (int) DB::table('products')->where('id', $product->id)->value($stockColumn));

        $this->actingAs($admin)->delete(route('admin.products.delete', $product->id))
            ->assertRedirect();
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_admin_inventory_search_filters_products_by_name_and_description(): void
    {
        $admin = $this->createAdmin();
        $categoryId = $this->createCategory();
        $this->createProduct($categoryId, 'Special Latte', 3);
        $this->createProduct($categoryId, 'House Tea', 3);

        DB::table('products')->where('id', $this->createProduct($categoryId, 'Coconut Drink', 3))
            ->update(['description' => 'A refreshing tropical blend']);

        $this->actingAs($admin)->get(route('admin.products', ['search' => 'Special']))
            ->assertOk()
            ->assertSee('Special Latte')
            ->assertDontSee('House Tea');

        $this->actingAs($admin)->get(route('admin.products', ['search' => 'tropical']))
            ->assertOk()
            ->assertSee('Coconut Drink')
            ->assertDontSee('Special Latte');
    }

    public function test_admin_can_upload_a_ten_mb_product_photo_but_not_larger(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $productId = $this->createProduct($this->createCategory(), 'Photo Upload', 2);
        $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/rQAAAABJRU5ErkJggg==');

        $this->actingAs($admin)->post(route('admin.products.photo', $productId), [
            'image' => UploadedFile::fake()->createWithContent('product.jpg', $image)->size(10240),
        ])->assertRedirect()->assertSessionHas('success');

        $storedImage = DB::table('products')->where('id', $productId)->value('image');
        $this->assertNotNull($storedImage);
        Storage::disk('public')->assertExists($storedImage);

        $this->actingAs($admin)->from(route('admin.products'))
            ->post(route('admin.products.photo', $productId), [
                'image' => UploadedFile::fake()->createWithContent('too-large.jpg', $image)->size(10241),
            ])
            ->assertRedirect(route('admin.products'))
            ->assertSessionHasErrors('image');
    }

    public function test_admin_login_redirects_to_the_admin_dashboard(): void
    {
        $admin = $this->createAdmin();

        $this->post(route('login'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_cashier_login_redirects_to_the_cashier_pos(): void
    {
        $cashier = $this->createCashier();

        $this->withSession(['url.intended' => route('admin.dashboard')])
            ->post(route('login'), [
                'email' => $cashier->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('cashier.pos', absolute: false));
    }

    public function test_language_switch_translates_customer_and_admin_pages(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->from(route('dashboard'))
            ->post(route('language.switch', 'id'))
            ->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Cerita Kopi Anda')
            ->assertSee('Pesanan Terbaru Anda');

        $admin = $this->createAdmin();
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Pusat kendali admin')
            ->assertSee('Kelola inventaris');

        $this->get(route('admin.products'))->assertOk();
    }

    public function test_customers_can_only_see_products_that_are_in_stock(): void
    {
        $categoryId = $this->createCategory();
        $inStock = $this->createProduct($categoryId, 'Available Latte', 3);
        $outOfStock = $this->createProduct($categoryId, 'Sold Out Latte', 0);

        $this->get(route('menu'))
            ->assertOk()
            ->assertSee('Available Latte')
            ->assertSee('Available')
            ->assertDontSee('Sold Out Latte');

        $this->actingAs(User::factory()->create())
            ->post(route('cart.add', $inStock), ['quantity' => 4])
            ->assertSessionHas('error');

        $this->post(route('cart.add', $outOfStock), ['quantity' => 1])
            ->assertSessionHas('error');
    }

    public function test_cashier_can_record_cash_pos_order_with_discount_tax_change_and_receipt(): void
    {
        $cashier = $this->createCashier();
        $categoryId = $this->createCategory();
        $productId = $this->createProduct($categoryId, 'POS Latte', 5);

        $this->actingAs($cashier)->get(route('cashier.pos'))
            ->assertOk()
            ->assertSee('In-store cash register')
            ->assertSee('POS Latte');

        $this->actingAs($cashier)->post(route('cashier.pos.store'), [
            'customer_name' => 'Briella',
            'payment_method' => 'cash',
            'discount_amount' => 2000,
            'tax_rate' => 10,
            'amount_received' => 30000,
            'items' => [['product_id' => $productId, 'quantity' => 2]],
        ])->assertRedirect();

        $order = DB::table('orders')->first();
        $payment = DB::table('payments')->first();
        $stockColumn = Schema::hasColumn('products', 'stock') ? 'stock' : 'stock_quantity';
        $statusColumn = Schema::hasColumn('orders', 'status') ? 'status' : 'order_status';

        $this->assertSame('pos', $order->order_type);
        $this->assertSame('Briella', $order->customer_name);
        $this->assertSame('cash', $order->payment_method);
        $this->assertSame('paid', $order->{$statusColumn});
        $this->assertEquals(24000, $order->subtotal);
        $this->assertEquals(2000, $order->discount_amount);
        $this->assertEquals(2200, $order->tax_amount);
        $this->assertEquals(10, $order->tax_rate);
        $this->assertEquals(24500, $order->total_amount);
        $this->assertEquals(300, $order->rounding_amount);
        $this->assertEquals(30000, $order->amount_received);
        $this->assertEquals(5500, $order->change_amount);
        $this->assertSame('paid', $payment->payment_status);
        $this->assertNull($payment->proof_image);
        $this->assertSame(3, (int) DB::table('products')->where('id', $productId)->value($stockColumn));

        $this->actingAs($cashier)->get(route('cashier.receipt', $order->id))
            ->assertOk()
            ->assertSee('Briella')
            ->assertSee($cashier->name)
            ->assertSee('POS Latte')
            ->assertSee('Rp24.500')
            ->assertSee('Rp5.500')
            ->assertSee('Tax (10.00%)')
            ->assertDontSee('Pembulatan 500')
            ->assertDontSee('Rp2.200')
            ->assertSee('Print receipt');

        $customer = User::factory()->create();
        $this->actingAs($customer)->get(route('cashier.receipt', $order->id))->assertForbidden();
    }

    public function test_cashier_can_record_qris_pos_order_without_receipt_upload(): void
    {
        $cashier = $this->createCashier();
        $productId = $this->createProduct($this->createCategory(), 'POS Tea', 3);

        $this->actingAs($cashier)->post(route('cashier.pos.store'), [
            'customer_name' => 'Walk-in QR guest',
            'payment_method' => 'qris',
            'items' => [['product_id' => $productId, 'quantity' => 1]],
        ])->assertRedirect();

        $order = DB::table('orders')->first();
        $payment = DB::table('payments')->first();
        $this->assertSame('qris', $order->payment_method);
        $this->assertEquals(12000, $order->amount_received);
        $this->assertEquals(0, $order->change_amount);
        $this->assertSame('paid', $payment->payment_status);
        $this->assertNull($payment->proof_image);
    }

    public function test_pos_rejects_underpayment_and_insufficient_stock_without_creating_sale(): void
    {
        $cashier = $this->createCashier();
        $productId = $this->createProduct($this->createCategory(), 'Limited POS Item', 2);

        $this->actingAs($cashier)->from(route('cashier.pos'))->post(route('cashier.pos.store'), [
            'customer_name' => 'Customer',
            'payment_method' => 'cash',
            'amount_received' => 1000,
            'items' => [['product_id' => $productId, 'quantity' => 1]],
        ])->assertRedirect(route('cashier.pos'))->assertSessionHasErrors('amount_received');

        $this->actingAs($cashier)->from(route('cashier.pos'))->post(route('cashier.pos.store'), [
            'customer_name' => 'Customer',
            'payment_method' => 'qris',
            'items' => [['product_id' => $productId, 'quantity' => 3]],
        ])->assertRedirect(route('cashier.pos'))->assertSessionHasErrors('items');

        $this->assertSame(0, DB::table('orders')->count());
        $this->assertSame(0, DB::table('payments')->count());
    }

    public function test_pos_rounds_totals_up_to_the_next_five_hundred_rupiah(): void
    {
        $cashier = $this->createCashier();
        $categoryId = $this->createCategory();

        foreach ([42100 => 42500, 55400 => 55500, 12700 => 13000] as $price => $expectedTotal) {
            $productId = $this->createProduct($categoryId, 'Rounding '.$price, 2);
            DB::table('products')->where('id', $productId)->update(['price' => $price]);

            $this->actingAs($cashier)->post(route('cashier.pos.store'), [
                'customer_name' => 'Rounding test',
                'payment_method' => 'qris',
                'items' => [['product_id' => $productId, 'quantity' => 1]],
            ])->assertRedirect();

            $order = DB::table('orders')->orderByDesc('id')->first();
            $this->assertEquals($expectedTotal, $order->total_amount);
            $this->assertEquals($expectedTotal - $price, $order->rounding_amount);
            $this->assertEquals($expectedTotal, $order->amount_received);
        }
    }

    private function createAdmin(): User
    {
        $role = Role::create(['name' => 'Admin', 'slug' => 'admin']);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function createCashier(): User
    {
        $role = Role::create(['name' => 'Cashier', 'slug' => 'cashier']);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function createCategory(): int
    {
        $nameColumn = Schema::hasColumn('categories', 'category_name') ? 'category_name' : 'name';
        $category = [
            $nameColumn => 'Coffee',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('categories', 'slug')) {
            $category['slug'] = 'coffee';
        }
        if (Schema::hasColumn('categories', 'is_active')) {
            $category['is_active'] = true;
        }

        return DB::table('categories')->insertGetId($category);
    }

    private function createProduct(int $categoryId, string $name, int $stock): int
    {
        $nameColumn = Schema::hasColumn('products', 'product_name') ? 'product_name' : 'name';
        $stockColumn = Schema::hasColumn('products', 'stock') ? 'stock' : 'stock_quantity';
        $product = [
            'category_id' => $categoryId,
            $nameColumn => $name,
            $stockColumn => $stock,
            'price' => 12000,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('products', 'slug')) {
            $product['slug'] = strtolower(str_replace(' ', '-', $name));
        }
        if (Schema::hasColumn('products', 'status')) {
            $product['status'] = 'available';
        }
        if (Schema::hasColumn('products', 'is_active')) {
            $product['is_active'] = true;
        }
        if (Schema::hasColumn('products', 'sort_order')) {
            $product['sort_order'] = 1;
        }

        return DB::table('products')->insertGetId($product);
    }

}
