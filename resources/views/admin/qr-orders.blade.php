@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <span class="eyebrow">{{ __('ui.admin_cashier') }}</span>
                <h1 class="fw-bold mb-0">{{ __('ui.qr_orders_title') }}</h1>
                <p class="text-muted mb-0">{{ __('ui.qr_orders_desc') }}</p>
            </div>
            <span class="status-pill">{{ __('ui.qr_auto_refresh') }}</span>
        </div>

        @if($localUrlWarning)
            <div class="qr-local-warning mb-4" role="alert">{{ __('ui.qr_local_url_warning') }}</div>
        @endif

        <div class="row g-3 mb-4">
            <div class="col-sm-6">
                <div class="dashboard-stat">
                    <div class="small text-muted">{{ __('ui.qr_pending_payment') }}</div>
                    <div class="fs-2 fw-bold">{{ $pendingPaymentCount }}</div>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="dashboard-stat">
                    <div class="small text-muted">{{ __('ui.qr_active_orders') }}</div>
                    <div class="fs-2 fw-bold">{{ $activeCount }}</div>
                </div>
            </div>
        </div>

        <div data-qr-orders-poll-url="{{ route('cashier.qr-orders.poll') }}"
             data-csrf-token="{{ csrf_token() }}"
             data-empty-text="{{ __('ui.qr_no_orders') }}"
             data-confirm-text="{{ __('ui.qr_confirm_payment') }}"
             data-processing-text="{{ __('ui.qr_mark_processing') }}"
             data-completed-text="{{ __('ui.qr_mark_completed') }}"
             data-receipt-text="{{ __('ui.qr_receipt') }}">
            <div id="qr-orders-list" class="d-grid gap-3">
                @forelse($orders as $order)
                    @php
                        $type = (string) $order->getAttribute('order_type');
                        $badgeClass = $order->status === 'pending'
                            ? 'qr-status-wait'
                            : ($order->status === 'completed'
                                ? 'qr-status-done'
                                : ($order->status === 'cancelled' ? 'qr-status-cancel' : 'qr-status-active'));
                        $itemsText = $order->items->map(fn ($item) => $item->quantity.'× '.($item->product?->name ?? __('ui.product_unavailable')).($item->notes ? ' ('.$item->notes.')' : ''))->implode(', ');
                    @endphp
                    <article class="qr-order-card">
                        <div class="qr-order-card-top">
                            <div>
                                <span class="qr-order-table">{{ $order->getAttribute('table_number') ?: '-' }}</span>
                                <span class="qr-order-type">{{ __('ui.qr_type_'.$type) }}</span>
                            </div>
                            <span class="qr-order-status {{ $badgeClass }}">{{ __('ui.status_'.$order->status) }}</span>
                        </div>
                        <div class="qr-order-number">{{ $order->order_number }} · {{ optional($order->created_at)->format('H:i') }}</div>
                        <div class="qr-order-customer">{{ $order->getAttribute('customer_name') ?: __('ui.guest') }} · {{ $order->payment_method }}</div>
                        <div class="qr-order-items">{{ $itemsText }}</div>
                        <div class="qr-order-card-bottom">
                            <strong>Rp{{ number_format((float) $order->total_amount, 0, ',', '.') }}</strong>
                            <div class="qr-order-actions">
                                <a href="{{ route('cashier.qr-orders.receipt', $order->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary">{{ __('ui.qr_receipt') }}</a>
                                @if($order->status === 'pending')
                                    <form method="POST" action="{{ route('cashier.qr-orders.payment', $order->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm qr-confirm-btn">{{ __('ui.qr_confirm_payment') }}</button>
                                    </form>
                                @elseif($order->status === 'paid')
                                    <form method="POST" action="{{ route('cashier.qr-orders.status', $order->id) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="status" value="processing">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">{{ __('ui.qr_mark_processing') }}</button>
                                    </form>
                                @elseif(in_array($order->status, ['processing', 'ready'], true))
                                    <form method="POST" action="{{ route('cashier.qr-orders.status', $order->id) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="status" value="completed">
                                        <button type="submit" class="btn btn-sm qr-complete-btn">{{ __('ui.qr_mark_completed') }}</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="qr-empty-orders">{{ __('ui.qr_no_orders') }}</div>
                @endforelse
            </div>
            <div class="mt-4">{{ $orders->links() }}</div>
        </div>
    </div>
@endsection
