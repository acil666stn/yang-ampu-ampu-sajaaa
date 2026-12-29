<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\QrTable;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QrOrderService
{
    public function menu(QrTable $table, ?string $search = null): array
    {
        $search = trim((string) $search);
        $stockColumn = $this->stockColumn();

        $products = Product::query()
            ->where('is_active', true)
            ->where($stockColumn, '>', 0)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->filter(fn (Product $product): bool => $product->price !== null && (float) $product->price > 0);

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $products = $products->filter(function (Product $product) use ($needle): bool {
                $haystack = mb_strtolower($product->name.' '.(string) $product->description.' '.(string) $product->category?->name);

                return str_contains($haystack, $needle);
            });
        }

        $categories = Category::query()->where('is_active', true)->orderBy('id')->get();

        $groups = $categories->map(function (Category $category) use ($products): array {
            return [
                'id' => $category->id,
                'name' => $category->name,
                'products' => $products->where('category_id', $category->id)->values(),
            ];
        })->filter(fn (array $group): bool => $group['products']->isNotEmpty())->values()->all();

        return [
            'groups' => $groups,
            'products' => $products->values(),
            'search' => $search,
        ];
    }

    public function cart(QrTable $table, Session $session): array
    {
        $lines = $session->get($this->cartKey($table), []);
        $ids = collect($lines)->pluck('product_id')->filter()->unique()->all();
        $products = Product::query()->whereIn('id', $ids)->get()->keyBy('id');

        $normalized = [];
        $items = [];
        $subtotal = 0.0;

        foreach (array_values((array) $lines) as $line) {
            $productId = (int) ($line['product_id'] ?? 0);
            $quantity = (int) ($line['quantity'] ?? 0);
            $note = trim((string) ($line['note'] ?? ''));
            $product = $products->get($productId);

            if (! $product || ! $product->is_active || $quantity < 1 || $product->stock_quantity < 1) {
                continue;
            }

            $quantity = min($quantity, $product->stock_quantity);
            $unitPrice = round((float) $product->price, 2);
            $lineTotal = round($unitPrice * $quantity, 2);
            $index = count($normalized);

            $normalized[] = [
                'product_id' => $productId,
                'quantity' => $quantity,
                'note' => $note,
            ];
            $items[] = [
                'index' => $index,
                'product_id' => $productId,
                'name' => $product->name,
                'image_url' => $product->image_url,
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'subtotal' => $lineTotal,
                'note' => $note,
                'available_stock' => $product->stock_quantity,
            ];
            $subtotal += $lineTotal;
        }

        $session->put($this->cartKey($table), $normalized);

        return [
            'items' => $items,
            'item_count' => array_sum(array_column($items, 'quantity')),
            'subtotal' => round($subtotal, 2),
            'total' => round($subtotal, 2),
        ];
    }

    public function addItem(QrTable $table, Session $session, int $productId, int $quantity, string $note = ''): array
    {
        $product = Product::query()->findOrFail($productId);

        if (! $product->is_active || $product->stock_quantity < 1) {
            throw ValidationException::withMessages(['product' => __('ui.qr_sold_out')]);
        }

        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => __('ui.qr_invalid_quantity')]);
        }

        $note = mb_substr(trim($note), 0, 200);
        $lines = array_values((array) $session->get($this->cartKey($table), []));

        foreach ($lines as &$line) {
            if ((int) $line['product_id'] === $productId && trim((string) ($line['note'] ?? '')) === $note) {
                $newQuantity = (int) $line['quantity'] + $quantity;

                if ($newQuantity > $product->stock_quantity) {
                    throw ValidationException::withMessages(['quantity' => __('ui.qr_stock_exceeded')]);
                }

                $line['quantity'] = $newQuantity;
                $session->put($this->cartKey($table), array_values($lines));

                return $this->cart($table, $session);
            }
        }
        unset($line);

        $existingQuantity = collect($lines)->where('product_id', $productId)->sum('quantity');

        if ($existingQuantity + $quantity > $product->stock_quantity) {
            throw ValidationException::withMessages(['quantity' => __('ui.qr_stock_exceeded')]);
        }

        $lines[] = [
            'product_id' => $productId,
            'quantity' => $quantity,
            'note' => $note,
        ];
        $session->put($this->cartKey($table), array_values($lines));

        return $this->cart($table, $session);
    }

    public function updateItem(QrTable $table, Session $session, int $index, int $quantity): array
    {
        $lines = array_values((array) $session->get($this->cartKey($table), []));
        abort_unless(isset($lines[$index]), 404);

        if ($quantity <= 0) {
            array_splice($lines, $index, 1);
            $session->put($this->cartKey($table), array_values($lines));

            return $this->cart($table, $session);
        }

        $productId = (int) $lines[$index]['product_id'];
        $product = Product::query()->findOrFail($productId);
        $otherQuantity = collect($lines)
            ->filter(fn ($line, $key) => $key !== $index && (int) $line['product_id'] === $productId)
            ->sum('quantity');

        if ($otherQuantity + $quantity > $product->stock_quantity) {
            throw ValidationException::withMessages(['quantity' => __('ui.qr_stock_exceeded')]);
        }

        $lines[$index]['quantity'] = $quantity;
        $session->put($this->cartKey($table), array_values($lines));

        return $this->cart($table, $session);
    }

    public function updateItemNote(QrTable $table, Session $session, int $index, string $note): array
    {
        $lines = array_values((array) $session->get($this->cartKey($table), []));
        abort_unless(isset($lines[$index]), 404);

        $lines[$index]['note'] = mb_substr(trim($note), 0, 200);
        $session->put($this->cartKey($table), array_values($lines));

        return $this->cart($table, $session);
    }

    public function checkoutKey(QrTable $table, Session $session): string
    {
        $key = $session->get($this->checkoutKeyName($table));

        if (! is_string($key) || $key === '') {
            $key = (string) Str::uuid();
            $session->put($this->checkoutKeyName($table), $key);
        }

        return $key;
    }

    public function store(Request $request, QrTable $table, Session $session): Order
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'payment_method' => ['required', 'in:qris,cash'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ], [
            'customer_name.required' => __('ui.qr_name_required'),
            'payment_method.required' => __('ui.qr_payment_required'),
        ]);

        $key = (string) ($data['idempotency_key'] ?? $this->checkoutKey($table, $session));

        $existing = Order::query()->where('idempotency_key', $key)->first();

        if ($existing) {
            $session->forget([$this->cartKey($table), $this->checkoutKeyName($table)]);

            return $existing;
        }

        $cart = $this->cart($table, $session);

        if (count($cart['items']) === 0) {
            throw ValidationException::withMessages(['cart' => __('ui.qr_cart_empty')]);
        }

        $order = DB::transaction(function () use ($table, $session, $data, $key, $cart): Order {
            $duplicate = Order::query()->where('idempotency_key', $key)->lockForUpdate()->first();

            if ($duplicate) {
                return $duplicate;
            }

            $products = Product::query()
                ->whereIn('id', array_column($cart['items'], 'product_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lines = [];
            $subtotal = 0.0;

            foreach ($cart['items'] as $item) {
                /** @var Product|null $product */
                $product = $products->get($item['product_id']);

                if (! $product || ! $product->is_active || $product->stock_quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'cart' => __('ui.qr_stock_changed', ['name' => $item['name']]),
                    ]);
                }

                $unitPrice = round((float) $product->price, 2);
                $lineTotal = round($unitPrice * $item['quantity'], 2);

                $lines[] = [
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'subtotal' => $lineTotal,
                    'notes' => $item['note'] ?: null,
                ];

                $subtotal += $lineTotal;
                $product->stock_quantity = $product->stock_quantity - $item['quantity'];
                $product->save();
            }

            $subtotal = round($subtotal, 2);
            $statusToken = bin2hex(random_bytes(24));

            $order = Order::query()->create([
                'order_number' => 'AMP-QR-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
                'customer_name' => trim($data['customer_name']),
                'payment_method' => $data['payment_method'],
                'order_type' => 'qr_table',
                'table_id' => $table->id,
                'table_number' => $table->table_number,
                'status' => 'pending',
                'subtotal' => $subtotal,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'total_amount' => $subtotal,
                'status_token' => $statusToken,
                'idempotency_key' => $key,
                'notes' => '',
            ]);

            $order->items()->createMany($lines);

            Payment::query()->create([
                'order_id' => $order->id,
                'payment_method' => $data['payment_method'],
                'payment_status' => 'pending',
                'amount' => $subtotal,
            ]);

            $orders = (array) $session->get($this->ordersKey($table), []);
            $orders[$order->order_number] = $statusToken;
            $session->put($this->ordersKey($table), $orders);
            $session->forget([$this->cartKey($table), $this->checkoutKeyName($table)]);

            return $order;
        }, 3);

        return $order->load(['items.product', 'payment']);
    }

    public function customerOrder(QrTable $table, Session $session, string $orderNumber, ?string $statusToken = null): ?Order
    {
        $orders = (array) $session->get($this->ordersKey($table), []);
        $expected = $statusToken ?: ($orders[$orderNumber] ?? null);

        if (! is_string($expected) || $expected === '') {
            return null;
        }

        return Order::query()
            ->where('order_number', $orderNumber)
            ->where('table_id', $table->id)
            ->where('status_token', $expected)
            ->with(['items.product', 'payment'])
            ->first();
    }

    public static function rupiah(float $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    private function cartKey(QrTable $table): string
    {
        return 'qr_cart.'.$table->token;
    }

    private function checkoutKeyName(QrTable $table): string
    {
        return 'qr_checkout_key.'.$table->token;
    }

    private function ordersKey(QrTable $table): string
    {
        return 'qr_orders.'.$table->token;
    }

    private function stockColumn(): string
    {
        return Schema::hasColumn('products', 'stock_quantity') ? 'stock_quantity' : 'stock';
    }
}
