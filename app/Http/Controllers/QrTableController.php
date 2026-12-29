<?php

namespace App\Http\Controllers;

use App\Models\QrTable;
use App\Services\QrOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QrTableController extends Controller
{
    public function __construct(private readonly QrOrderService $orders)
    {
    }

    public function menu(Request $request, string $token): View|\Illuminate\Http\Response
    {
        $table = $this->resolveTable($token);

        if (! $table || ! $table->is_active) {
            return $this->invalid($table ? 'inactive' : $request->query('reason'));
        }

        $menu = $this->orders->menu($table, $request->query('q'));
        $cart = $this->orders->cart($table, $request->session());
        $checkoutKey = $this->orders->checkoutKey($table, $request->session());

        return view('qr.menu', ['token' => $token, ...compact('table', 'menu', 'cart', 'checkoutKey')]);
    }

    public function add(Request $request, string $token): JsonResponse|RedirectResponse|\Illuminate\Http\Response
    {
        $table = $this->resolveTable($token);

        if (! $table || ! $table->is_active) {
            return $this->invalidJsonOrRedirect($request, $table ? 'inactive' : null);
        }

        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        $cart = $this->orders->addItem(
            $table,
            $request->session(),
            (int) $validated['product_id'],
            (int) $validated['quantity'],
            (string) ($validated['note'] ?? '')
        );

        if ($request->expectsJson()) {
            return response()->json(['cart' => $cart]);
        }

        return redirect()->route('qr.table', ['token' => $token])->with('success', __('ui.qr_added_to_cart'));
    }

    public function update(Request $request, string $token, int $index): JsonResponse|RedirectResponse|\Illuminate\Http\Response
    {
        $table = $this->resolveTable($token);

        if (! $table || ! $table->is_active) {
            return $this->invalidJsonOrRedirect($request, $table ? 'inactive' : null);
        }

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $cart = $this->orders->updateItem(
            $table,
            $request->session(),
            $index,
            (int) $validated['quantity']
        );

        if ($request->expectsJson()) {
            return response()->json(['cart' => $cart]);
        }

        return redirect()->route('qr.table', ['token' => $token]);
    }

    public function updateNote(Request $request, string $token, int $index): JsonResponse|RedirectResponse|\Illuminate\Http\Response
    {
        $table = $this->resolveTable($token);

        if (! $table || ! $table->is_active) {
            return $this->invalidJsonOrRedirect($request, $table ? 'inactive' : null);
        }

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        $cart = $this->orders->updateItemNote(
            $table,
            $request->session(),
            $index,
            (string) ($validated['note'] ?? '')
        );

        if ($request->expectsJson()) {
            return response()->json(['cart' => $cart]);
        }

        return redirect()->route('qr.table', ['token' => $token]);
    }

    public function checkout(Request $request, string $token): View|RedirectResponse|\Illuminate\Http\Response
    {
        $table = $this->resolveTable($token);

        if (! $table || ! $table->is_active) {
            return $this->invalid($table ? 'inactive' : $request->query('reason'));
        }

        $cart = $this->orders->cart($table, $request->session());
        $checkoutKey = $this->orders->checkoutKey($table, $request->session());

        if (count($cart['items']) === 0) {
            return redirect()->route('qr.table', ['token' => $token])
                ->with('error', __('ui.qr_cart_empty'));
        }

        return view('qr.checkout', ['token' => $token, ...compact('table', 'cart', 'checkoutKey')]);
    }

    public function placeOrder(Request $request, string $token): RedirectResponse|\Illuminate\Http\Response
    {
        $table = $this->resolveTable($token);

        if (! $table || ! $table->is_active) {
            return $this->invalid($table ? 'inactive' : $request->query('reason'));
        }

        try {
            $order = $this->orders->store($request, $table, $request->session());
        } catch (\Illuminate\Validation\ValidationException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['errors' => $exception->errors()], 422);
            }

            return redirect()->route('qr.checkout', ['token' => $token])
                ->withErrors($exception->errors())
                ->withInput();
        }

        return redirect()->route('qr.status', [
            'token' => $token,
            'orderNumber' => $order->order_number,
            't' => $order->status_token,
        ]);
    }

    public function status(Request $request, string $token, string $orderNumber): View|\Illuminate\Http\Response
    {
        $table = $this->resolveTable($token);

        if (! $table || ! $table->is_active) {
            return $this->invalid($table ? 'inactive' : $request->query('reason'));
        }

        $order = $this->orders->customerOrder(
            $table,
            $request->session(),
            $orderNumber,
            $request->query('t')
        );

        abort_unless($order, 403);

        return view('qr.status', ['token' => $token, ...compact('table', 'order')]);
    }

    public function orderStatus(Request $request, string $token, string $orderNumber): JsonResponse|\Illuminate\Http\Response
    {
        $table = $this->resolveTable($token);

        if (! $table || ! $table->is_active) {
            return response()->json([
                'message' => $table ? __('ui.qr_table_inactive') : __('ui.qr_invalid_token'),
            ], 404);
        }

        $order = $this->orders->customerOrder(
            $table,
            $request->session(),
            $orderNumber,
            $request->query('t')
        );

        abort_unless($order, 403);

        return response()->json([
            'order_number' => $order->order_number,
            'status' => $order->status,
            'payment_status' => $order->payment?->payment_status,
            'step' => $this->step($order->status),
            'updated_at' => optional($order->updated_at)->toIso8601String(),
        ])->header('Cache-Control', 'no-store');
    }

    public function invalid(?string $reason = null): \Illuminate\Http\Response
    {
        return response()->view('qr.invalid', [
            'reason' => $reason === 'inactive'
                ? __('ui.qr_table_inactive')
                : __('ui.qr_invalid_token'),
        ], 404);
    }

    private function invalidJsonOrRedirect(Request $request, ?string $reason = null): JsonResponse|RedirectResponse|\Illuminate\Http\Response
    {
        $message = $reason === 'inactive'
            ? __('ui.qr_table_inactive')
            : __('ui.qr_invalid_token');

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 404);
        }

        return $this->invalid($reason);
    }

    private function resolveTable(string $token): ?QrTable
    {
        return QrTable::query()->where('token', $token)->first();
    }

    private function step(?string $status): int
    {
        return match ($status) {
            'paid' => 1,
            'processing', 'ready' => 2,
            'completed' => 3,
            default => 0,
        };
    }
}
