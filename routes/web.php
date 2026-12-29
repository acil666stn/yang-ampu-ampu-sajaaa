<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QrTableController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/language/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['en', 'id'], true), 404);

    session(['locale' => $locale]);

    return back();
})->name('language.switch');
Route::get('/menu', [MenuController::class, 'index'])->name('menu');
Route::get('/menu/{product:slug}', [MenuController::class, 'show'])->name('product.show');

Route::middleware('throttle:60,1')->prefix('meja/{token}')->name('qr.')->group(function () {
    Route::get('/', [QrTableController::class, 'menu'])->name('table');
    Route::post('/cart', [QrTableController::class, 'add'])->name('cart.add');
    Route::post('/cart/{index}', [QrTableController::class, 'update'])->name('cart.update');
    Route::post('/cart/{index}/note', [QrTableController::class, 'updateNote'])->name('cart.note');
    Route::get('/checkout', [QrTableController::class, 'checkout'])->name('checkout');
    Route::post('/orders', [QrTableController::class, 'placeOrder'])->name('orders.store');
    Route::get('/pesanan/{orderNumber}', [QrTableController::class, 'status'])->name('status');
    Route::get('/pesanan/{orderNumber}/status', [QrTableController::class, 'orderStatus'])->name('order-status');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', function () {
        $role = auth()->user()->role?->slug;

        if ($role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($role === 'cashier') {
            return redirect()->route('cashier.pos');
        }

        $orders = auth()->user()->orders()->with(['items.product', 'payment'])->latest()->get();

        return view('dashboard', compact('orders'));
    })->name('dashboard');

    Route::middleware('role:admin,customer')->group(function () {
        Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
        Route::post('/cart/add/{product}', [CartController::class, 'add'])->name('cart.add');
        Route::post('/cart/update/{cartItem}', [CartController::class, 'update'])->name('cart.update');
        Route::post('/cart/remove/{cartItem}', [CartController::class, 'remove'])->name('cart.remove');

        Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
        Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

        Route::get('/checkout/{order}/payment', [CheckoutController::class, 'payment'])->name('checkout.payment');
        Route::post('/checkout/{order}/payment-proof', [CheckoutController::class, 'uploadProof'])->middleware('throttle:10,1')->name('checkout.payment-proof');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('dashboard');
        Route::get('/orders', [AdminController::class, 'orders'])->name('orders');
        Route::get('/orders/export', [AdminController::class, 'exportOrders'])->name('orders.export');
        Route::get('/orders/{order}', [AdminController::class, 'orderDetails'])->name('orders.show');
        Route::get('/products', [AdminController::class, 'products'])->name('products');
        Route::post('/products', [AdminController::class, 'storeProduct'])->name('products.store');
        Route::put('/products/{product}', [AdminController::class, 'updateProduct'])->name('products.update');
        Route::post('/products/{product}/photo', [AdminController::class, 'updateProductPhoto'])->name('products.photo');
        Route::delete('/products/{product}', [AdminController::class, 'deleteProduct'])->name('products.delete');
        Route::get('/payments/{payment}/proof', [AdminController::class, 'paymentProof'])->name('payment-proof');
        Route::post('/payments/{payment}/approve', [AdminController::class, 'approvePayment'])->name('payment-approve');
        Route::post('/payments/{payment}/reject', [AdminController::class, 'rejectPayment'])->name('payment-reject');
        Route::get('/tables', [AdminController::class, 'tables'])->name('tables');
        Route::post('/tables', [AdminController::class, 'storeTable'])->name('tables.store');
        Route::put('/tables/{table}', [AdminController::class, 'updateTable'])->name('tables.update');
        Route::post('/tables/{table}/token', [AdminController::class, 'regenerateTableToken'])->name('tables.token');
        Route::delete('/tables/{table}', [AdminController::class, 'deleteTable'])->name('tables.delete');
        Route::get('/tables/{table}/qr', [AdminController::class, 'tableQr'])->name('tables.qr');
        Route::get('/tables/{table}/qr/download', [AdminController::class, 'downloadTableQr'])->name('tables.qr.download');
        Route::get('/qr-orders/{order}/receipt', [AdminController::class, 'receipt'])->name('qr-orders.receipt');
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::delete('/users/{user}', [AdminController::class, 'deleteUser'])->name('users.delete');
    });

    Route::middleware('role:cashier')->prefix('cashier')->name('cashier.')->group(function () {
        Route::get('/pos', [AdminController::class, 'pos'])->name('pos');
        Route::post('/pos', [AdminController::class, 'storePosOrder'])->name('pos.store');
        Route::get('/pos/{order}/receipt', [AdminController::class, 'receipt'])->name('receipt');
        Route::get('/orders', [AdminController::class, 'orders'])->name('orders');
        Route::get('/orders/{order}', [AdminController::class, 'orderDetails'])->name('orders.show');
        Route::get('/payments/{payment}/proof', [AdminController::class, 'paymentProof'])->name('payment-proof');
        Route::get('/qr-orders', [AdminController::class, 'qrOrders'])->name('qr-orders');
        Route::get('/qr-orders/poll', [AdminController::class, 'qrOrdersPoll'])->name('qr-orders.poll');
        Route::post('/qr-orders/{order}/payment', [AdminController::class, 'confirmQrPayment'])->name('qr-orders.payment');
        Route::post('/qr-orders/{order}/status', [AdminController::class, 'updateQrOrderStatus'])->name('qr-orders.status');
        Route::get('/qr-orders/{order}/receipt', [AdminController::class, 'receipt'])->name('qr-orders.receipt');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });
});

require __DIR__.'/auth.php';
