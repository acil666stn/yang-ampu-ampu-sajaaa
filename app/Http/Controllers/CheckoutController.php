<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $user = auth()->user()->load('customerProfile');
        $cart = $user->cart()->with('items.product')->first();

        if (! $cart || $cart->items->isEmpty()) {
            return redirect()->route('menu')->with('error', __('ui.cart_empty'));
        }

        if ($this->customerProfileIsIncomplete($user)) {
            return redirect()->route('profile.edit')->with('error', __('ui.complete_profile_before_checkout'));
        }

        return view('checkout', [
            'cart' => $cart,
            'qrImagePath' => config('payments.qris_image'),
            'qrImageAvailable' => file_exists(public_path(config('payments.qris_image'))),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user()->load('customerProfile');
        if ($this->customerProfileIsIncomplete($user)) {
            return redirect()->route('profile.edit')->with('error', __('ui.complete_profile_before_checkout'));
        }

        if (! file_exists(public_path(config('payments.qris_image')))) {
            return back()->with('error', __('ui.qris_setup_contact_shop'));
        }

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $orderId = DB::transaction(function () use ($validated) {
            $cart = Cart::where('user_id', auth()->id())->lockForUpdate()->first();

            if (! $cart) {
                throw ValidationException::withMessages(['cart' => __('ui.cart_empty')]);
            }

            $cartItems = $cart->items()->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages(['cart' => __('ui.cart_empty')]);
            }

            $items = [];
            $subtotal = 0;
            $stockColumn = Schema::hasColumn('products', 'stock') ? 'stock' : 'stock_quantity';

            foreach ($cartItems as $cartItem) {
                $product = Product::whereKey($cartItem->product_id)->lockForUpdate()->firstOrFail();

                if (! $product->is_active || $product->price === null) {
                    throw ValidationException::withMessages([
                        'cart' => __('ui.product_unavailable_online', ['name' => $product->name]),
                    ]);
                }

                if ((int) $product->{$stockColumn} < $cartItem->quantity) {
                    throw ValidationException::withMessages([
                        'cart' => __('ui.product_stock_insufficient', ['name' => $product->name]),
                    ]);
                }

                $lineTotal = (float) $product->price * $cartItem->quantity;
                $subtotal += $lineTotal;
                $items[] = [$cartItem, $product, $lineTotal];
            }

            $orderCode = 'AMP-'.Str::upper(Str::random(8));
            $now = now();
            $orderData = [
                Schema::hasColumn('orders', 'order_code') ? 'order_code' : 'order_number' => $orderCode,
                Schema::hasColumn('orders', 'user_id') ? 'user_id' : 'customer_id' => auth()->id(),
                'total_amount' => $subtotal,
            ];

            $this->addIfColumn($orderData, 'orders', 'order_date', $now);
            $this->addIfColumn($orderData, 'orders', 'order_status', 'pending');
            $this->addIfColumn($orderData, 'orders', 'status', 'pending');
            $this->addIfColumn($orderData, 'orders', 'payment_method', 'qris');
            $this->addIfColumn($orderData, 'orders', 'notes', $validated['notes'] ?? null);
            $this->addIfColumn($orderData, 'orders', 'subtotal', $subtotal);
            $this->addIfColumn($orderData, 'orders', 'discount_amount', 0);
            $this->addIfColumn($orderData, 'orders', 'tax_amount', 0);
            $this->addIfColumn($orderData, 'orders', 'order_type', 'online');
            $this->addIfColumn($orderData, 'orders', 'created_at', $now);
            $this->addIfColumn($orderData, 'orders', 'updated_at', $now);

            $orderId = DB::table('orders')->insertGetId($orderData);
            $orderItemsTable = Schema::hasTable('order_details') ? 'order_details' : 'order_items';

            foreach ($items as [$cartItem, $product, $lineTotal]) {
                $orderItemData = [
                    'order_id' => $orderId,
                    'product_id' => $product->id,
                    'quantity' => $cartItem->quantity,
                    'subtotal' => $lineTotal,
                ];

                $this->addIfColumn($orderItemData, $orderItemsTable, 'price', $product->price);
                $this->addIfColumn($orderItemData, $orderItemsTable, 'unit_price', $product->price);
                $this->addIfColumn($orderItemData, $orderItemsTable, 'notes', $validated['notes'] ?? null);
                $this->addIfColumn($orderItemData, $orderItemsTable, 'created_at', $now);
                $this->addIfColumn($orderItemData, $orderItemsTable, 'updated_at', $now);

                DB::table($orderItemsTable)->insert($orderItemData);

                $stockUpdated = DB::table('products')
                    ->where('id', $product->id)
                    ->where($stockColumn, '>=', $cartItem->quantity)
                    ->decrement($stockColumn, $cartItem->quantity, ['updated_at' => now()]);

                if ($stockUpdated !== 1) {
                    throw ValidationException::withMessages([
                        'cart' => __('ui.stock_changed_review_cart'),
                    ]);
                }
            }

            $paymentData = [
                'order_id' => $orderId,
                'amount' => $subtotal,
                'payment_status' => 'pending',
            ];

            $this->addIfColumn($paymentData, 'payments', 'payment_method', 'qris');
            $this->addIfColumn($paymentData, 'payments', 'proof_image', null);
            $this->addIfColumn($paymentData, 'payments', 'payment_reference', $orderCode);
            $this->addIfColumn($paymentData, 'payments', 'payment_date', null);
            $this->addIfColumn($paymentData, 'payments', 'paid_at', null);
            $this->addIfColumn($paymentData, 'payments', 'created_at', $now);
            $this->addIfColumn($paymentData, 'payments', 'updated_at', $now);

            DB::table('payments')->insert($paymentData);
            $cart->items()->delete();

            return $orderId;
        });

        return redirect()->route('checkout.payment', $orderId)
            ->with('success', __('ui.order_placed_upload_receipt'));
    }

    public function payment(Order $order): View
    {
        abort_unless((int) $order->customer_id === (int) auth()->id(), 403);

        $order->load(['items.product', 'payment', 'customer.customerProfile']);

        abort_unless($order->payment, 404);

        return view('checkout.payment', [
            'order' => $order,
            'proofSubmitted' => (bool) $order->payment->proof_image,
            'qrImagePath' => config('payments.qris_image'),
            'qrImageAvailable' => file_exists(public_path(config('payments.qris_image'))),
        ]);
    }

    public function uploadProof(Request $request, Order $order): RedirectResponse
    {
        abort_unless((int) $order->customer_id === (int) auth()->id(), 403);
        abort_unless(file_exists(public_path(config('payments.qris_image'))), 503, __('ui.qris_not_configured'));

        $validated = $request->validate([
            'proof_image' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'whatsapp_source' => ['required', 'in:profile,other'],
            'customer_whatsapp' => ['required_if:whatsapp_source,other', 'nullable', 'string', 'max:25', 'regex:/^[0-9+()\-\s]+$/'],
            'email_source' => ['required', 'in:profile,other'],
            'customer_email' => ['required_if:email_source,other', 'nullable', 'email', 'max:255'],
            'shipping_method' => ['required', 'string', 'in:pickup,delivery,courier'],
            'shipping_address_source' => ['required_if:shipping_method,delivery,courier', 'nullable', 'in:profile,other'],
            'shipping_details' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $shippingMethod = ucfirst($validated['shipping_method']);
        $shippingDetails = trim((string) ($validated['shipping_details'] ?? ''));
        $notes = trim((string) ($validated['notes'] ?? ''));

        $customer = $order->customer()->with('customerProfile')->firstOrFail();
        $whatsapp = $validated['whatsapp_source'] === 'profile'
            ? trim((string) $customer->phone)
            : trim((string) ($validated['customer_whatsapp'] ?? ''));
        $email = $validated['email_source'] === 'profile'
            ? trim((string) $customer->email)
            : trim((string) ($validated['customer_email'] ?? ''));

        if ($whatsapp === '' || ! preg_match('/^[0-9+()\-\s]{1,25}$/', $whatsapp)) {
            throw ValidationException::withMessages(['customer_whatsapp' => __('ui.profile_whatsapp_invalid')]);
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['customer_email' => __('ui.profile_email_invalid')]);
        }

        if ($validated['shipping_method'] !== 'pickup') {
            if (($validated['shipping_address_source'] ?? null) === 'profile') {
                $shippingDetails = trim((string) $customer->customerProfile?->address);
            }

            if ($shippingDetails === '') {
                throw ValidationException::withMessages([
                    'shipping_details' => __('ui.shipping_details_required'),
                ]);
            }
        } else {
            $shippingDetails = '';
        }

        $payment = $order->payment;

        abort_unless($payment && $payment->payment_status === 'pending', 422, __('ui.payment_not_awaiting_receipt'));

        $proofPath = $validated['proof_image']->store('payment-proofs', 'local');

        if (! $proofPath) {
            throw new \RuntimeException('The payment receipt could not be saved.');
        }

        try {
            DB::transaction(function () use ($payment, $proofPath, $validated, $shippingMethod, $shippingDetails, $notes, $order, $whatsapp, $email) {
                $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

                if ($lockedPayment->payment_status !== 'pending') {
                    throw ValidationException::withMessages([
                        'proof_image' => __('ui.payment_not_awaiting_receipt'),
                    ]);
                }

                $orderNotes = [
                    $order->notes,
                    'WhatsApp: '.$whatsapp,
                    'Email: '.$email,
                    'Shipping: '.$shippingMethod.($shippingDetails !== '' ? ' - '.$shippingDetails : ''),
                    'Buyer covers shipping cost: Yes',
                ];

                if ($notes !== '') {
                    $orderNotes[] = 'Customer notes: '.$notes;
                }

                $combinedNotes = implode(' | ', array_filter(array_map('trim', $orderNotes), fn ($value) => $value !== ''));

                if (Schema::hasColumn('orders', 'notes')) {
                    DB::table('orders')->where('id', $order->id)->update([
                        'notes' => $combinedNotes,
                        'updated_at' => now(),
                    ]);
                }

                DB::table('payments')->where('id', $lockedPayment->id)->update([
                    'proof_image' => $proofPath,
                    'updated_at' => now(),
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($proofPath);
            throw $exception;
        }

        return redirect()->route('dashboard')->with('success', __('ui.receipt_uploaded_waiting'));
    }

    private function addIfColumn(array &$attributes, string $table, string $column, mixed $value): void
    {
        if (Schema::hasColumn($table, $column)) {
            $attributes[$column] = $value;
        }
    }

    private function customerProfileIsIncomplete(User $user): bool
    {
        return blank($user->name)
            || blank($user->email)
            || blank($user->phone)
            || blank($user->customerProfile?->address);
    }
}
