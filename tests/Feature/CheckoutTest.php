<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['payments.qris_image' => 'images/Qris1.jpeg']);
    }

    public function test_customer_can_place_a_qris_order_and_upload_a_receipt(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create();
        $productId = $this->addProductToCart($customer);

        $response = $this->actingAs($customer)->post(route('checkout.store'), [
            'notes' => 'Less ice',
        ]);

        $order = DB::table('orders')->first();
        $payment = DB::table('payments')->first();

        $response->assertRedirect(route('checkout.payment', $order->id));
        $this->assertSame('qris', Schema::hasColumn('orders', 'payment_method') ? $order->payment_method : $payment->payment_method);
        $this->assertSame('pending', $order->status ?? $order->order_status);
        $this->assertSame('pending', $payment->payment_status);
        $stockColumn = Schema::hasColumn('products', 'stock') ? 'stock' : 'stock_quantity';
        $this->assertSame(8, (int) DB::table('products')->where('id', $productId)->value($stockColumn));
        $this->assertSame(0, CartItem::count());

        $this->get(route('checkout.payment', $order->id))
            ->assertOk()
            ->assertSee('Pay with QRIS')
            ->assertSee(asset('images/Qris1.jpeg'))
            ->assertSee('Upload your transfer receipt');

        $response = $this->post(route('checkout.payment-proof', $order->id), [
            'proof_image' => $this->fakeReceipt(),
            'whatsapp_source' => 'other',
            'customer_whatsapp' => '081234567890',
            'email_source' => 'other',
            'customer_email' => 'customer@example.com',
            'shipping_method' => 'delivery',
            'shipping_address_source' => 'other',
            'shipping_details' => 'Jl. Sudirman No. 12, Bandung',
            'notes' => 'Please call before delivery.',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertNotNull(DB::table('payments')->where('id', $payment->id)->value('proof_image'));
        $this->assertStringContainsString('WhatsApp: 081234567890', DB::table('orders')->where('id', $order->id)->value('notes'));
        $this->assertStringContainsString('Shipping: Delivery - Jl. Sudirman No. 12, Bandung', DB::table('orders')->where('id', $order->id)->value('notes'));
    }

    public function test_checkout_does_not_reserve_stock_until_the_qris_image_is_configured(): void
    {
        config(['payments.qris_image' => 'images/missing-test-qris.png']);
        $customer = User::factory()->create();
        $productId = $this->addProductToCart($customer);

        $this->actingAs($customer)
            ->post(route('checkout.store'))
            ->assertSessionHas('error');

        $this->assertSame(0, DB::table('orders')->count());
        $this->assertSame(0, DB::table('payments')->count());
        $stockColumn = Schema::hasColumn('products', 'stock') ? 'stock' : 'stock_quantity';
        $this->assertSame(10, (int) DB::table('products')->where('id', $productId)->value($stockColumn));
        $this->assertSame(1, CartItem::count());
    }

    public function test_admin_can_approve_a_customer_payment(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create();
        $this->addProductToCart($customer);
        $this->actingAs($customer)->post(route('checkout.store'));

        $order = DB::table('orders')->first();
        $paymentId = DB::table('payments')->value('id');
        $proofPath = $this->fakeReceipt()->store('payment-proofs', 'local');
        DB::table('payments')->where('id', $paymentId)->update(['proof_image' => $proofPath]);

        $adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $this->actingAs($admin)
            ->post(route('admin.payment-approve', $paymentId))
            ->assertRedirect();

        $this->assertSame('paid', DB::table('payments')->where('id', $paymentId)->value('payment_status'));
    }

    public function test_admin_can_view_online_order_details(): void
    {
        $customer = User::factory()->create();
        $this->addProductToCart($customer);
        $this->actingAs($customer)->post(route('checkout.store'), ['notes' => 'No ice']);

        $order = DB::table('orders')->first();
        DB::table('orders')->where('id', $order->id)->update([
            'notes' => 'WhatsApp: 0876543123 | Email: customer@example.com | Shipping: Delivery - Jalan Grilya Barat RT 3 RW 2, Tanjung, South Purwokerto, Banyumas via Gosend | Customer notes: No ice',
        ]);
        $adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order->id))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Test Latte')
            ->assertSee('0876543123')
            ->assertSee('customer@example.com')
            ->assertSee('Jalan Grilya Barat')
            ->assertSee('No ice')
            ->assertSee('Confirm order on WhatsApp')
            ->assertSee('https://wa.me/62876543123?text=', false);

        app()->setLocale('en');
        $loadedOrder = \App\Models\Order::with(['customer', 'items.product'])->findOrFail($order->id);
        $whatsAppUrl = $loadedOrder->whatsappConfirmationUrl();
        $this->assertNotNull($whatsAppUrl);
        $this->assertStringStartsWith('https://wa.me/62876543123?text=', $whatsAppUrl);
        parse_str((string) parse_url($whatsAppUrl, PHP_URL_QUERY), $query);
        $message = $query['text'] ?? '';
        $this->assertStringContainsString('Test Latte x 2', $message);
        $this->assertStringContainsString("- Test Latte x 2\n", $message);
        $this->assertStringContainsString('- *Alamat pengantaran:* Jalan Grilya Barat RT 3 RW 2', $message);
        $this->assertStringContainsString('dengan kurir Gosend', $message);
        $this->assertStringContainsString('30–60 menit', $message);
        $this->assertStringStartsWith('Halooo, Kak *', $message);
        $this->assertStringContainsString('_AmpuCoffe_', $message);
        $this->assertStringContainsString("*{$order->order_number}*\n- Test Latte x 2\n", $message);
        $this->assertStringContainsString("- *Total pembayaran:* Rp", $message);
        $this->assertStringContainsString("- Perkiraan waktu tiba sekitar *30–60 menit*", $message);
        $this->assertStringContainsString("\n\n> *Catatan pembeli:* No ice", $message);
        $this->assertStringContainsString('_Salam hangat, Tim AmpuCoffe. Dikelola oleh BrieLLaYB._', $message);
        $this->assertStringNotContainsString(' via ', $message);
        $this->assertStringNotContainsString('Hello, this is AmpuCoffe', $message);
        $this->assertStringNotContainsString('Total: Rp', $message);
    }

    public function test_admin_order_dates_use_jakarta_time_and_export_includes_the_selected_month(): void
    {
        $customer = User::factory()->create();
        $this->addProductToCart($customer);
        $this->actingAs($customer)->post(route('checkout.store'));

        $order = DB::table('orders')->first();
        DB::table('orders')->where('id', $order->id)->update([
            'status' => 'paid',
            'created_at' => '2026-11-01 17:30:00',
        ]);
        $adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $this->actingAs($admin)
            ->get(route('admin.orders'))
            ->assertOk()
            ->assertSee('02 Nov 2026')
            ->assertSee('Save & Export')
            ->assertSee('Online orders')
            ->assertSee('In-store orders')
            ->assertSee('data-export-filename', false);

        $response = $this->actingAs($admin)->get(route('admin.orders.export', [
            'month' => 11,
            'year' => 2026,
        ]));
        $response->assertOk();
        $response->assertHeader('content-disposition', 'attachment; filename=November-Sales-Report-2026.csv');
        $this->assertStringContainsString($order->order_number, $response->streamedContent());
    }

    public function test_admin_can_save_a_profile_address_and_choose_it_for_delivery(): void
    {
        Storage::fake('local');
        $adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $customer = User::factory()->create(['role_id' => $adminRole->id]);
        $address = 'Jl. Melati No. 7, Bandung';

        $this->actingAs($customer)
            ->patch(route('profile.update'), [
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => '081234567890',
                'address' => $address,
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertSame($address, $customer->customerProfile()->value('address'));
        $productId = $this->addProductToCart($customer);
        $this->actingAs($customer)->post(route('checkout.store'));
        $order = DB::table('orders')->first();

        $this->get(route('checkout.payment', $order->id))
            ->assertOk()
            ->assertSee($address)
            ->assertSee('Use my saved profile address');

        $this->actingAs($customer)->post(route('checkout.payment-proof', $order->id), [
            'proof_image' => $this->fakeReceipt(),
            'whatsapp_source' => 'profile',
            'email_source' => 'profile',
            'shipping_method' => 'delivery',
            'shipping_address_source' => 'profile',
            'shipping_details' => 'A different address submitted by the browser',
        ])->assertRedirect(route('dashboard'));

        $savedNotes = DB::table('orders')->where('id', $order->id)->value('notes');
        $this->assertStringContainsString('Shipping: Delivery - '.$address, $savedNotes);
        $this->assertStringNotContainsString('A different address submitted by the browser', $savedNotes);
        $this->assertSame(8, (int) DB::table('products')->where('id', $productId)->value(
            Schema::hasColumn('products', 'stock') ? 'stock' : 'stock_quantity'
        ));
    }

    public function test_checkout_requires_complete_customer_profile(): void
    {
        $customer = User::factory()->create();
        $this->addProductToCart($customer);
        $customer->forceFill(['phone' => null])->save();
        $customer->customerProfile()->update(['address' => null]);

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('error');

        $this->post(route('checkout.store'))
            ->assertRedirect(route('profile.edit'));

        $this->assertSame(0, DB::table('orders')->count());
    }

    public function test_admin_can_preview_qris_and_securely_open_the_uploaded_customer_receipt(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create();
        $this->addProductToCart($customer);
        $this->actingAs($customer)->post(route('checkout.store'));

        $payment = DB::table('payments')->first();
        $receipt = $this->fakeReceipt();
        $receiptPath = $receipt->store('payment-proofs', 'local');
        DB::table('payments')->where('id', $payment->id)->update(['proof_image' => $receiptPath]);

        $adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Customer transfer receipt')
            ->assertSee(route('admin.payment-proof', $payment->id), false)
            ->assertSee(asset('images/Qris1.jpeg'), false);

        $this->get(route('admin.payment-proof', $payment->id))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');

        $this->actingAs($customer)
            ->get(route('admin.payment-proof', $payment->id))
            ->assertForbidden();
    }

    public function test_admin_can_reject_a_qris_payment(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create();
        $productId = $this->addProductToCart($customer);
        $this->actingAs($customer)->post(route('checkout.store'));

        $paymentId = DB::table('payments')->value('id');
        $proofPath = $this->fakeReceipt()->store('payment-proofs', 'local');
        DB::table('payments')->where('id', $paymentId)->update(['proof_image' => $proofPath]);

        $adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $this->actingAs($admin)
            ->post(route('admin.payment-reject', $paymentId))
            ->assertRedirect();

        $this->assertSame('failed', DB::table('payments')->where('id', $paymentId)->value('payment_status'));
    }

    private function addProductToCart(User $customer): int
    {
        if (blank($customer->phone)) {
            $customer->forceFill(['phone' => '081234567890'])->save();
        }
        $customer->customerProfile()->updateOrCreate([], [
            'address' => $customer->customerProfile()->value('address') ?: 'Jl. Contoh No. 1, Bandung',
        ]);

        $categoryNameColumn = Schema::hasColumn('categories', 'category_name') ? 'category_name' : 'name';
        $category = [$categoryNameColumn => 'Test Drinks', 'created_at' => now(), 'updated_at' => now()];
        if (Schema::hasColumn('categories', 'slug')) {
            $category['slug'] = 'test-drinks';
        }
        if (Schema::hasColumn('categories', 'is_active')) {
            $category['is_active'] = true;
        }

        $categoryId = DB::table('categories')->insertGetId($category);
        $productNameColumn = Schema::hasColumn('products', 'product_name') ? 'product_name' : 'name';
        $stockColumn = Schema::hasColumn('products', 'stock') ? 'stock' : 'stock_quantity';
        $product = [
            'category_id' => $categoryId,
            $productNameColumn => 'Test Latte',
            'price' => 12000,
            $stockColumn => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('products', 'slug')) {
            $product['slug'] = 'test-latte';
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
        if (Schema::hasColumn('products', 'is_featured')) {
            $product['is_featured'] = false;
        }

        $productId = DB::table('products')->insertGetId($product);
        $cart = Cart::create(['user_id' => $customer->id]);
        $cartItem = [
            'cart_id' => $cart->id,
            'product_id' => $productId,
            'quantity' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $cartPriceColumn = Schema::hasColumn('cart_items', 'price') ? 'price' : 'unit_price';
        $cartItem[$cartPriceColumn] = 12000;
        if (Schema::hasColumn('cart_items', 'subtotal')) {
            $cartItem['subtotal'] = 24000;
        }
        DB::table('cart_items')->insert($cartItem);

        return $productId;
    }

    private function fakeReceipt(): UploadedFile
    {
        $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/rQAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent('receipt.png', $image);
    }
}
