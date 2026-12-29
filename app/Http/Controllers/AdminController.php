<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Category;
use App\Models\QrTable;
use App\Models\Role;
use App\Models\User;
use App\Services\QrCodeGenerator;
use App\Services\QrOrderService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function users()
    {
        $users = User::with('role')->orderBy('name')->get();
        $roles = Role::orderBy('name')->get();

        return view('admin.users', compact('users', 'roles'));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'alpha_dash', 'min:3', 'max:30', 'unique:users,username'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'status' => ['required', 'in:active,inactive,blocked'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['email_verified_at'] = now();
        User::create($validated);

        return redirect()->route('admin.users')->with('success', 'User created successfully.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'alpha_dash', 'min:3', 'max:30', 'unique:users,username,'.$user->id],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'status' => ['required', 'in:active,inactive,blocked'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (filled($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('admin.users')->with('success', 'User updated successfully.');
    }

    public function deleteUser(User $user): RedirectResponse
    {
        abort_if($user->id === auth()->id(), 422, 'You cannot delete your own account.');

        $user->delete();

        return redirect()->route('admin.users')->with('success', 'User deleted successfully.');
    }

    public function index()
    {
        $orders = Order::with(['customer', 'items.product', 'payment'])->latest()->take(8)->get();
        $statusColumn = Schema::hasColumn('orders', 'status') ? 'status' : 'order_status';
        $salesStatusColumn = $statusColumn;
        $pendingOrders = Order::where($statusColumn, 'pending')->count();
        $totalSales = Order::whereIn($salesStatusColumn, ['paid', 'processing', 'completed'])->sum('total_amount');
        $stockColumn = Schema::hasColumn('products', 'stock') ? 'stock' : 'stock_quantity';
        $lowStockProducts = Product::where($stockColumn, '<=', 10)->orderBy($stockColumn, 'asc')->get();
        $productCount = Product::count();
        $products = Product::with('category')->latest()->take(10)->get();
        $today = now()->startOfDay();
        $sixMonthsAgo = $today->copy()->startOfMonth()->subMonths(5);
        $salesByDay = [];
        $salesByMonth = [];

        foreach (Order::whereIn($salesStatusColumn, ['paid', 'processing', 'completed'])
            ->where('created_at', '>=', $sixMonthsAgo)
            ->get(['created_at', 'total_amount']) as $order) {
            $date = Carbon::parse($order->created_at);
            $dayKey = $date->format('Y-m-d');
            $monthKey = $date->format('Y-m');
            $salesByDay[$dayKey] = ($salesByDay[$dayKey] ?? 0) + (float) $order->total_amount;
            $salesByMonth[$monthKey] = ($salesByMonth[$monthKey] ?? 0) + (float) $order->total_amount;
        }

        $dailySales = collect(range(6, 0))->map(function (int $daysAgo) use ($today, $salesByDay) {
            $date = $today->copy()->subDays($daysAgo);

            return ['label' => $date->translatedFormat('D'), 'total' => $salesByDay[$date->format('Y-m-d')] ?? 0];
        });
        $monthlySales = collect(range(5, 0))->map(function (int $monthsAgo) use ($today, $salesByMonth) {
            $date = $today->copy()->startOfMonth()->subMonths($monthsAgo);

            return ['label' => $date->translatedFormat('M'), 'total' => $salesByMonth[$date->format('Y-m')] ?? 0];
        });

        return view('admin.dashboard', compact(
            'orders',
            'products',
            'productCount',
            'lowStockProducts',
            'pendingOrders',
            'totalSales',
            'dailySales',
            'monthlySales',
        ));
    }

    public function orders(Request $request)
    {
        $period = in_array($request->query('period'), ['daily', 'monthly'], true) ? $request->query('period') : 'daily';
        $selectedDate = $request->query('date');
        $selectedMonth = $request->query('month');
        $selectedYear = $request->query('year');
        $businessNow = Carbon::now('UTC')->timezone(config('app.business_timezone'));
        $exportMonth = (string) $businessNow->month;
        $exportYear = (string) $businessNow->year;
        $orders = Order::with(['customer', 'items.product', 'payment'])->latest()->paginate(15);
        $reportData = $this->salesReportRows($period, $selectedDate, $selectedMonth, $selectedYear);
        $totalRevenue = (float) $reportData->sum('total_sales');
        $totalOrders = (int) $reportData->sum('order_count');
        $availableDates = $this->availableReportDates();
        $availableMonths = $this->availableReportMonths();
        $availableYears = $this->availableReportYears();
        $availableYears[] = [
            'value' => (string) $businessNow->year,
            'label' => (string) $businessNow->year,
        ];
        $availableYears = collect($availableYears)->unique('value')->sortByDesc('value')->values()->all();
        $onlineOrders = $orders->getCollection()->filter(fn ($order) => ! $this->isInStoreOrder($order));
        $inStoreOrders = $orders->getCollection()->filter(fn ($order) => $this->isInStoreOrder($order));

        return view('admin.orders', compact(
            'orders',
            'onlineOrders',
            'inStoreOrders',
            'period',
            'selectedDate',
            'selectedMonth',
            'selectedYear',
            'reportData',
            'totalRevenue',
            'totalOrders',
            'availableDates',
            'availableMonths',
            'availableYears',
            'exportMonth',
            'exportYear',
        ));
    }

    public function exportOrders(Request $request)
    {
        $validated = $request->validate([
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2000,2100'],
        ]);
        $start = Carbon::createFromDate(
            (int) $validated['year'],
            (int) $validated['month'],
            1,
            config('app.business_timezone')
        )->startOfMonth();
        $end = $start->copy()->addMonth();
        $utcStart = $start->copy()->utc();
        $utcEnd = $end->copy()->utc();
        $statusColumn = Schema::hasColumn('orders', 'status') ? 'status' : 'order_status';
        $orders = Order::with(['customer', 'payment'])
            ->whereIn($statusColumn, ['paid', 'processing', 'completed'])
            ->whereNotNull('total_amount')
            ->where('created_at', '>=', $utcStart)
            ->where('created_at', '<', $utcEnd)
            ->orderBy('created_at')
            ->get();
        $monthLabel = $start->copy()->locale('en')->translatedFormat('F');
        $filename = str_replace(' ', '-', $monthLabel.'-Sales-Report-'.$start->year).'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $columns = ['Date', 'Order number', 'Customer', 'Payment method', 'Payment status', 'Order status', 'Sales'];

        $callback = function () use ($columns, $orders) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $columns);

            foreach ($orders as $order) {
                $orderDate = Carbon::parse($order->created_at, 'UTC')
                    ->timezone(config('app.business_timezone'));
                fputcsv($handle, [
                    $orderDate->format('Y-m-d H:i'),
                    $order->order_number,
                    $order->getAttribute('customer_name') ?: ($order->customer?->name ?? 'Guest'),
                    $order->payment?->payment_method ?? $order->payment_method,
                    $order->payment?->payment_status,
                    $order->status,
                    (float) $order->total_amount,
                ]);
            }

            fclose($handle);
        };

        return response()->streamDownload($callback, $filename, $headers);
    }

    public function products(Request $request)
    {
        $categoryNameColumn = Schema::hasColumn('categories', 'category_name') ? 'category_name' : 'name';
        $productNameColumn = Schema::hasColumn('products', 'product_name') ? 'product_name' : 'name';
        $search = trim((string) $request->query('search', ''));
        $productFilter = function ($query) use ($productNameColumn, $search) {
            if ($search !== '') {
                $query->where(function ($query) use ($productNameColumn, $search) {
                    $query->where($productNameColumn, 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            }

            $query->orderBy('sort_order')->orderBy('id');
        };

        $categoriesQuery = Category::with(['products' => $productFilter])
            ->orderBy($categoryNameColumn);

        if ($search !== '') {
            $categoriesQuery->whereHas('products', function ($query) use ($productNameColumn, $search) {
                $query->where(function ($query) use ($productNameColumn, $search) {
                    $query->where($productNameColumn, 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            });
        }

        $categories = $categoriesQuery->get();

        return view('admin.products', compact('categories', 'search'));
    }

    public function pos()
    {
        $stockColumn = Schema::hasColumn('products', 'stock') ? 'stock' : 'stock_quantity';
        $statusColumn = Schema::hasColumn('products', 'status') ? 'status' : 'is_active';
        $categoryNameColumn = Schema::hasColumn('categories', 'category_name') ? 'category_name' : 'name';
        $categories = Category::with(['products' => function ($query) use ($stockColumn, $statusColumn) {
            $query->where($stockColumn, '>', 0)
                ->where($statusColumn, $statusColumn === 'status' ? 'available' : true)
                ->whereNotNull('price')
                ->orderBy('sort_order')
                ->orderBy('id');
        }])
            ->orderBy($categoryNameColumn)
            ->get();

        return view('admin.pos', compact('categories'));
    }

    public function storePosOrder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'payment_method' => ['required', 'in:cash,qris'],
            'order_type' => ['nullable', 'in:pos,dine_in,take_away'],
            'discount_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'amount_received' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'notes' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $orderId = DB::transaction(function () use ($validated) {
            $stockColumn = Schema::hasColumn('products', 'stock') ? 'stock' : 'stock_quantity';
            $items = [];
            $subtotal = 0.0;

            foreach ($validated['items'] as $requestedItem) {
                $product = Product::whereKey($requestedItem['product_id'])->lockForUpdate()->first();
                $quantity = (int) $requestedItem['quantity'];

                if (! $product || ! $product->is_active || $product->price === null) {
                    throw ValidationException::withMessages([
                        'items' => 'A selected product is no longer available.',
                    ]);
                }
                if ((int) $product->{$stockColumn} < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => $product->name.' has insufficient stock.',
                    ]);
                }

                $lineSubtotal = round((float) $product->price * $quantity, 2);
                $subtotal += $lineSubtotal;
                $items[] = [$product, $quantity, $lineSubtotal];
            }

            $discount = round((float) ($validated['discount_amount'] ?? 0), 2);
            if ($discount > $subtotal) {
                throw ValidationException::withMessages([
                    'discount_amount' => 'Discount cannot be greater than the subtotal.',
                ]);
            }

            $taxRate = (float) ($validated['tax_rate'] ?? 0);
            $tax = round(($subtotal - $discount) * $taxRate / 100, 2);
            $unroundedTotal = round($subtotal - $discount + $tax, 2);
            $total = (int) (ceil($unroundedTotal / 500) * 500);
            $roundingAmount = round($total - $unroundedTotal, 2);
            $received = $validated['payment_method'] === 'cash'
                ? (float) ($validated['amount_received'] ?? 0)
                : $total;

            if ($received < $total) {
                throw ValidationException::withMessages([
                    'amount_received' => 'Amount received must cover the total due.',
                ]);
            }

            $now = now();
            $orderCode = 'AMP-POS-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
            $orderData = [
                Schema::hasColumn('orders', 'order_code') ? 'order_code' : 'order_number' => $orderCode,
                Schema::hasColumn('orders', 'user_id') ? 'user_id' : 'customer_id' => auth()->id(),
                'total_amount' => $total,
                'payment_method' => $validated['payment_method'],
                'order_status' => 'paid',
                'order_date' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            foreach ([
                'customer_name' => $validated['customer_name'],
                'cashier_id' => auth()->id(),
                'order_type' => $validated['order_type'] ?? 'pos',
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'tax_rate' => $taxRate,
                'rounding_amount' => $roundingAmount,
                'amount_received' => $received,
                'change_amount' => round($received - $total, 2),
                'notes' => $validated['notes'] ?? null,
                'status' => 'paid',
            ] as $column => $value) {
                if (Schema::hasColumn('orders', $column)) {
                    $orderData[$column] = $value;
                }
            }

            foreach (['order_code', 'order_number', 'user_id', 'customer_id', 'order_status', 'order_date', 'payment_method'] as $column) {
                if (! Schema::hasColumn('orders', $column)) {
                    unset($orderData[$column]);
                }
            }

            $orderId = DB::table('orders')->insertGetId($orderData);
            $itemsTable = Schema::hasTable('order_details') ? 'order_details' : 'order_items';

            foreach ($items as [$product, $quantity, $lineSubtotal]) {
                $itemData = [
                    'order_id' => $orderId,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'subtotal' => $lineSubtotal,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                foreach (['price' => (float) $product->price, 'unit_price' => (float) $product->price] as $column => $value) {
                    if (Schema::hasColumn($itemsTable, $column)) {
                        $itemData[$column] = $value;
                    }
                }
                foreach (['price', 'unit_price', 'created_at', 'updated_at'] as $column) {
                    if (! Schema::hasColumn($itemsTable, $column)) {
                        unset($itemData[$column]);
                    }
                }
                DB::table($itemsTable)->insert($itemData);

                $updated = DB::table('products')
                    ->where('id', $product->id)
                    ->where($stockColumn, '>=', $quantity)
                    ->decrement($stockColumn, $quantity, ['updated_at' => $now]);
                if ($updated !== 1) {
                    throw ValidationException::withMessages([
                        'items' => $product->name.' stock changed during checkout. Please try again.',
                    ]);
                }
            }

            $paymentData = [
                'order_id' => $orderId,
                'amount' => $total,
                'payment_status' => $this->successfulPaymentStatus(),
                'created_at' => $now,
                'updated_at' => $now,
            ];
            foreach ([
                'payment_method' => $validated['payment_method'],
                'payment_date' => $now,
                'paid_at' => $now,
                'payment_reference' => $orderCode,
                'proof_image' => null,
            ] as $column => $value) {
                if (Schema::hasColumn('payments', $column)) {
                    $paymentData[$column] = $value;
                }
            }
            foreach (['payment_method', 'payment_date', 'paid_at', 'payment_reference', 'proof_image'] as $column) {
                if (! Schema::hasColumn('payments', $column)) {
                    unset($paymentData[$column]);
                }
            }
            DB::table('payments')->insert($paymentData);

            return $orderId;
        });

        return redirect()->route('cashier.receipt', $orderId)
            ->with('success', __('ui.in_store_order_recorded'));
    }

    public function receipt(Order $order)
    {
        abort_unless(Schema::hasColumn('orders', 'order_type')
            && $this->isInStoreOrder($order), 404);

        $order->load(['items.product', 'payment']);

        return view('admin.receipt', compact('order'));
    }

    public function tables()
    {
        $tables = QrTable::query()->orderBy('table_number')->get();
        $qrGenerator = app(QrCodeGenerator::class);
        $appUrl = (string) config('app.url');
        $localUrlWarning = QrTable::isLocalAppUrl();

        return view('admin.tables', compact('tables', 'qrGenerator', 'appUrl', 'localUrlWarning'));
    }

    public function storeTable(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'table_number' => ['required', 'string', 'max:50', 'unique:qr_tables,table_number'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        QrTable::query()->create([
            'table_number' => trim($validated['table_number']),
            'token' => bin2hex(random_bytes(24)),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->route('admin.tables')->with('success', __('ui.qr_table_created'));
    }

    public function updateTable(Request $request, QrTable $table): RedirectResponse
    {
        $validated = $request->validate([
            'table_number' => ['required', 'string', 'max:50', 'unique:qr_tables,table_number,'.$table->id],
            'is_active' => ['required', 'boolean'],
        ]);

        $table->update([
            'table_number' => trim($validated['table_number']),
            'is_active' => (bool) $validated['is_active'],
        ]);

        return redirect()->route('admin.tables')->with('success', __('ui.qr_table_updated'));
    }

    public function regenerateTableToken(QrTable $table): RedirectResponse
    {
        $table->update(['token' => bin2hex(random_bytes(24))]);

        return redirect()->route('admin.tables')->with('success', __('ui.qr_token_regenerated'));
    }

    public function deleteTable(QrTable $table): RedirectResponse
    {
        $table->delete();

        return redirect()->route('admin.tables')->with('success', __('ui.qr_table_deleted'));
    }

    public function tableQr(QrTable $table): \Illuminate\Http\Response
    {
        $svg = app(QrCodeGenerator::class)->svg($table->url());

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function downloadTableQr(QrTable $table): \Illuminate\Http\Response
    {
        $svg = app(QrCodeGenerator::class)->svg($table->url());
        $filename = 'qr-meja-'.preg_replace('/[^A-Za-z0-9_-]+/', '-', $table->table_number).'.svg';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function qrOrders()
    {
        $orders = Order::with(['items.product', 'payment', 'table'])
            ->whereIn('order_type', ['qr_table', 'dine_in', 'take_away'])
            ->latest()
            ->paginate(20);
        $pendingPaymentCount = Order::query()
            ->whereIn('order_type', ['qr_table', 'dine_in', 'take_away'])
            ->where('status', 'pending')
            ->count();
        $activeCount = Order::query()
            ->whereIn('order_type', ['qr_table', 'dine_in', 'take_away'])
            ->whereIn('status', ['paid', 'processing', 'ready'])
            ->count();
        $appUrl = (string) config('app.url');
        $localUrlWarning = QrTable::isLocalAppUrl();

        return view('admin.qr-orders', compact(
            'orders',
            'pendingPaymentCount',
            'activeCount',
            'appUrl',
            'localUrlWarning'
        ));
    }

    public function qrOrdersPoll(): JsonResponse
    {
        $orders = Order::with(['items.product', 'payment'])
            ->whereIn('order_type', ['qr_table', 'dine_in', 'take_away'])
            ->latest()
            ->take(30)
            ->get()
            ->map(fn (Order $order) => $this->serializeQrOrder($order))
            ->values();

        return response()->json([
            'orders' => $orders,
            'pending_count' => $orders->filter(fn (array $order) => $order['status'] === 'pending')->count(),
            'server_time' => now()->toIso8601String(),
        ])->header('Cache-Control', 'no-store');
    }

    public function confirmQrPayment(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        abort_unless($this->isInStoreOrder($order), 404);

        DB::transaction(function () use ($order) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $payment = Payment::query()->where('order_id', $locked->id)->lockForUpdate()->first();

            if ($payment && $payment->payment_status === 'pending') {
                $payment->update([
                    'payment_status' => $this->successfulPaymentStatus(),
                    'paid_at' => now(),
                    'payment_reference' => $payment->payment_reference ?: $locked->order_number,
                    ...($this->hasPaymentDateColumn() ? ['payment_date' => now()] : []),
                ]);
            }

            if ($locked->status === 'pending') {
                $locked->update([
                    'status' => 'paid',
                    'cashier_id' => auth()->id(),
                ]);
            }
        });

        $order->refresh()->load(['items.product', 'payment']);

        if ($request->expectsJson()) {
            return response()->json(['order' => $this->serializeQrOrder($order)]);
        }

        return back()->with('success', __('ui.qr_payment_confirmed'));
    }

    public function updateQrOrderStatus(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        abort_unless($this->isInStoreOrder($order), 404);

        $validated = $request->validate([
            'status' => ['required', 'in:processing,ready,completed,cancelled'],
        ]);
        $status = (string) $validated['status'];

        if (in_array($status, ['processing', 'ready', 'completed'], true)
            && $order->payment
            && $order->payment->payment_status !== $this->successfulPaymentStatus()) {
            $message = __('ui.qr_confirm_payment_first');

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        DB::transaction(function () use ($order, $status) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($status === 'cancelled' && $locked->status !== 'cancelled') {
                $stockColumn = Schema::hasColumn('products', 'stock') ? 'stock' : 'stock_quantity';
                $itemsTable = Schema::hasTable('order_details') ? 'order_details' : 'order_items';

                foreach (DB::table($itemsTable)->where('order_id', $locked->id)->get(['product_id', 'quantity']) as $item) {
                    DB::table('products')->where('id', $item->product_id)
                        ->increment($stockColumn, $item->quantity, ['updated_at' => now()]);
                }
            }

            $locked->update([
                'status' => $status,
                'cashier_id' => auth()->id(),
            ]);
        });

        $order->refresh()->load(['items.product', 'payment']);

        if ($request->expectsJson()) {
            return response()->json(['order' => $this->serializeQrOrder($order)]);
        }

        return back()->with('success', __('ui.qr_order_status_updated'));
    }

    public function orderDetails(Order $order)
    {
        abort_unless(! Schema::hasColumn('orders', 'order_type')
            || $order->getAttribute('order_type') !== 'pos', 404);

        $order->load(['customer', 'items.product', 'payment']);

        return view('admin.order-details', compact('order'));
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);
        $data = $this->productData($validated);
        $data['slug'] = $this->uniqueProductSlug($validated['name']);
        $data['created_at'] = now();
        $data['updated_at'] = now();
        if (Schema::hasColumn('products', 'sort_order')) {
            $data['sort_order'] = ((int) DB::table('products')->max('sort_order')) + 1;
        }
        if (Schema::hasColumn('products', 'is_featured')) {
            $data['is_featured'] = false;
        }

        $photo = $request->validate([
            'image' => ['nullable', 'image', 'max:10240'],
        ])['image'] ?? null;

        if ($photo) {
            $imagePath = $photo->store('products', 'public');
            if (! $imagePath) {
                throw new \RuntimeException('The product photo could not be saved.');
            }
            $data['image'] = $imagePath;
        }

        DB::table('products')->insert($data);

        return back()->with('success', __('ui.product_added_inventory'));
    }

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validateProduct($request);
        $data = $this->productData($validated);
        $data['slug'] = $this->uniqueProductSlug($validated['name'], $product->id);
        $data['updated_at'] = now();

        DB::table('products')->where('id', $product->id)->update($data);

        return back()->with('success', __('ui.product_inventory_updated'));
    }

    public function updateProductPhoto(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'image' => ['required', 'image', 'max:10240'],
        ]);
        $imagePath = $validated['image']->store('products', 'public');

        if (! $imagePath) {
            throw new \RuntimeException('The product photo could not be saved. Check write permissions for storage/app/public.');
        }

        $oldImage = $product->getRawOriginal('image');
        try {
            DB::table('products')->where('id', $product->id)->update([
                'image' => $imagePath,
                'updated_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($imagePath);
            throw $exception;
        }

        $this->deleteUnreferencedProductImage($oldImage);

        return back()->with('success', __('ui.product_photo_updated'));
    }

    public function deleteProduct(Product $product): RedirectResponse
    {
        $orderItemsTable = Schema::hasTable('order_details') ? 'order_details' : 'order_items';
        $hasOrderHistory = Schema::hasTable($orderItemsTable)
            && DB::table($orderItemsTable)->where('product_id', $product->id)->exists();
        $hasCartItems = Schema::hasTable('cart_items')
            && DB::table('cart_items')->where('product_id', $product->id)->exists();

        if ($hasOrderHistory || $hasCartItems) {
            return back()->with('error', __('ui.product_linked_order_cart'));
        }

        $image = $product->getRawOriginal('image');
        DB::table('products')->where('id', $product->id)->delete();

        $this->deleteUnreferencedProductImage($image);

        return back()->with('success', __('ui.product_removed_inventory'));
    }

    public function paymentProof(Payment $payment)
    {
        abort_unless($payment->proof_image && Storage::disk('local')->exists($payment->proof_image), 404);

        return Storage::disk('local')->response($payment->proof_image);
    }

    public function approvePayment(Payment $payment): RedirectResponse
    {
        try {
            DB::transaction(function () use ($payment) {
                $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

                if ($lockedPayment->payment_status !== 'pending' || ! $lockedPayment->proof_image) {
                    throw ValidationException::withMessages([
                        'payment' => 'Only payments with an uploaded receipt can be approved.',
                    ]);
                }

                DB::table('payments')->where('id', $lockedPayment->id)->update([
                    'payment_status' => $this->successfulPaymentStatus(),
                    'updated_at' => now(),
                    ...($this->hasPaymentDateColumn() ? ['payment_date' => now()] : []),
                    ...(Schema::hasColumn('payments', 'paid_at') ? ['paid_at' => now()] : []),
                ]);

                $orderStatusColumn = Schema::hasColumn('orders', 'status') ? 'status' : 'order_status';
                DB::table('orders')->where('id', $lockedPayment->order_id)->update([
                    $orderStatusColumn => 'paid',
                    'updated_at' => now(),
                ]);
            });

            return back()->with('success', __('ui.payment_approved_order_paid'));
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->errors()['payment'][0] ?? __('ui.payment_cannot_approve'));
        } catch (\Throwable $exception) {
            return back()->with('error', 'Approval failed: '.$exception->getMessage());
        }
    }

    public function rejectPayment(Payment $payment): RedirectResponse
    {
        try {
            DB::transaction(function () use ($payment) {
                $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

                if ($lockedPayment->payment_status !== 'pending' || ! $lockedPayment->proof_image) {
                    throw ValidationException::withMessages([
                        'payment' => 'Only payments with an uploaded receipt can be rejected.',
                    ]);
                }

                DB::table('payments')->where('id', $lockedPayment->id)->update([
                    'payment_status' => 'failed',
                    'updated_at' => now(),
                ]);

                $orderStatusColumn = Schema::hasColumn('orders', 'status') ? 'status' : 'order_status';
                DB::table('orders')->where('id', $lockedPayment->order_id)->update([
                    $orderStatusColumn => 'cancelled',
                    'updated_at' => now(),
                ]);

                $stockColumn = Schema::hasColumn('products', 'stock') ? 'stock' : 'stock_quantity';
                $orderItemsTable = Schema::hasTable('order_details') ? 'order_details' : 'order_items';

                foreach (DB::table($orderItemsTable)->where('order_id', $lockedPayment->order_id)->get(['product_id', 'quantity']) as $item) {
                    DB::table('products')->where('id', $item->product_id)
                        ->increment($stockColumn, $item->quantity, ['updated_at' => now()]);
                }
            });

            return back()->with('success', __('ui.payment_rejected_stock_returned'));
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->errors()['payment'][0] ?? __('ui.payment_cannot_reject'));
        } catch (\Throwable $exception) {
            return back()->with('error', 'Rejection failed: '.$exception->getMessage());
        }
    }

    private function salesReportRows(string $period, ?string $selectedDate = null, ?string $selectedMonth = null, ?string $selectedYear = null): \Illuminate\Support\Collection
    {
        $statusColumn = Schema::hasColumn('orders', 'status') ? 'status' : 'order_status';
        $query = Order::query()
            ->whereIn($statusColumn, ['paid', 'processing', 'completed'])
            ->whereNotNull('total_amount');

        if ($selectedYear && $selectedYear !== 'all') {
            $query->whereRaw($this->businessYearExpression().' = ?', [$selectedYear]);
        }

        if ($selectedMonth && $selectedMonth !== 'all') {
            $query->whereRaw($this->businessMonthExpression().' = ?', [$selectedMonth]);
        }

        if ($selectedDate && $selectedDate !== 'all') {
            $query->whereRaw($this->businessDateExpression().' = ?', [$selectedDate]);
        }

        $dateExpression = $period === 'monthly'
            ? $this->businessMonthExpression()
            : $this->businessDateExpression();

        $rows = $query->select([
            DB::raw($dateExpression.' as label'),
            DB::raw('COUNT(*) as order_count'),
            DB::raw('SUM(total_amount) as total_sales'),
        ])->groupBy(DB::raw($dateExpression))->orderBy('label', 'desc')->get();

        return $rows->map(function ($row) {
            return [
                'label' => $row->label,
                'order_count' => (int) ($row->order_count ?? 0),
                'total_sales' => (float) ($row->total_sales ?? 0),
            ];
        });
    }

    private function availableReportDates(): array
    {
        $rows = Order::query()
            ->whereNotNull('created_at')
            ->select(DB::raw($this->businessDateExpression().' as value'))
            ->groupByRaw($this->businessDateExpression())
            ->orderBy('value', 'desc')
            ->get();

        return $rows->map(fn ($row) => [
            'value' => $row->value,
            'label' => Carbon::parse($row->value, config('app.business_timezone'))->translatedFormat('d M Y'),
        ])->all();
    }

    private function availableReportMonths(): array
    {
        $rows = Order::query()
            ->whereNotNull('created_at')
            ->select(DB::raw($this->businessMonthExpression().' as value'))
            ->groupByRaw($this->businessMonthExpression())
            ->orderBy('value', 'desc')
            ->get();

        return $rows->map(fn ($row) => [
            'value' => $row->value,
            'label' => Carbon::createFromFormat('Y-m', $row->value)->translatedFormat('M Y'),
        ])->all();
    }

    private function availableReportYears(): array
    {
        $rows = Order::query()
            ->whereNotNull('created_at')
            ->select(DB::raw($this->businessYearExpression().' as value'))
            ->groupByRaw($this->businessYearExpression())
            ->orderBy('value', 'desc')
            ->get();

        return $rows->map(fn ($row) => [
            'value' => (string) $row->value,
            'label' => (string) $row->value,
        ])->all();
    }

    private function businessDateExpression(): string
    {
        return DB::getDriverName() === 'mysql'
            ? 'DATE(DATE_ADD(created_at, INTERVAL 7 HOUR))'
            : "date(datetime(created_at, '+7 hours'))";
    }

    private function businessMonthExpression(): string
    {
        return DB::getDriverName() === 'mysql'
            ? "DATE_FORMAT(DATE_ADD(created_at, INTERVAL 7 HOUR), '%Y-%m')"
            : "strftime('%Y-%m', datetime(created_at, '+7 hours'))";
    }

    private function businessYearExpression(): string
    {
        return DB::getDriverName() === 'mysql'
            ? 'YEAR(DATE_ADD(created_at, INTERVAL 7 HOUR))'
            : "strftime('%Y', datetime(created_at, '+7 hours'))";
    }

    private function isInStoreOrder(Order $order): bool
    {
        return in_array($order->getAttribute('order_type'), ['pos', 'qr_table', 'dine_in', 'take_away'], true);
    }

    private function serializeQrOrder(Order $order): array
    {
        $payment = $order->payment;
        $type = (string) $order->getAttribute('order_type');

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'order_type' => $type,
            'type_label' => __('ui.qr_type_'.$type),
            'table_number' => $order->getAttribute('table_number') ?: ($order->table?->table_number ?: '-'),
            'customer_name' => $order->getAttribute('customer_name') ?: ($order->customer?->name ?? '-'),
            'payment_method' => $order->payment_method ?: ($payment?->payment_method ?? '-'),
            'payment_status' => $payment?->payment_status ?? 'pending',
            'status' => $order->status,
            'status_label' => __('ui.status_'.$order->status),
            'total_amount' => (float) $order->total_amount,
            'total_formatted' => QrOrderService::rupiah((float) $order->total_amount),
            'created_at' => optional($order->created_at)->format('H:i'),
            'updated_at' => optional($order->updated_at)->toIso8601String(),
            'items' => $order->items->map(fn ($item) => [
                'name' => $item->product?->name ?? __('ui.product_unavailable'),
                'quantity' => (int) $item->quantity,
                'notes' => $item->notes,
            ])->values()->all(),
            'receipt_url' => route('cashier.qr-orders.receipt', $order->id),
            'confirm_url' => route('cashier.qr-orders.payment', $order->id),
            'status_url' => route('cashier.qr-orders.status', $order->id),
        ];
    }

    private function successfulPaymentStatus(): string
    {
        if (DB::getDriverName() !== 'mysql') {
            return 'paid';
        }

        $column = DB::selectOne("SHOW COLUMNS FROM payments LIKE 'payment_status'");

        return str_contains($column->Type ?? '', "'success'") ? 'success' : 'paid';
    }

    private function hasPaymentDateColumn(): bool
    {
        return Schema::hasColumn('payments', 'payment_date');
    }

    private function validateProduct(Request $request): array
    {
        return $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'stock' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ]);
    }

    private function productData(array $validated): array
    {
        $nameColumn = Schema::hasColumn('products', 'product_name') ? 'product_name' : 'name';
        $stockColumn = Schema::hasColumn('products', 'stock') ? 'stock' : 'stock_quantity';
        $data = [
            'category_id' => $validated['category_id'],
            $nameColumn => $validated['name'],
            'price' => $validated['price'] ?? null,
            $stockColumn => $validated['stock'],
        ];

        if (Schema::hasColumn('products', 'description')) {
            $data['description'] = $validated['description'] ?? null;
        }
        if (Schema::hasColumn('products', 'status')) {
            $data['status'] = (int) $validated['stock'] > 0 ? 'available' : 'unavailable';
        }
        if (Schema::hasColumn('products', 'is_active')) {
            $data['is_active'] = (int) $validated['stock'] > 0;
        }
        return $data;
    }

    private function uniqueProductSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $suffix = 2;

        while (DB::table('products')
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    private function deleteUnreferencedProductImage(?string $imagePath): void
    {
        if (! $imagePath || ! str_starts_with($imagePath, 'products/')) {
            return;
        }

        if (DB::table('products')->where('image', $imagePath)->exists()) {
            return;
        }

        Storage::disk('public')->delete($imagePath);
    }
}
