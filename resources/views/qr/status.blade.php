<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#2c1d17">
    <title>{{ __('ui.qr_status_title') }} · AmpuCoffe</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/LogoAmpu.jpeg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="qr-page qr-subpage">
    <header class="qr-topbar sticky-top">
        <div class="qr-topbar-main">
            <a href="{{ route('qr.table', $token) }}" class="qr-back-link" aria-label="{{ __('ui.qr_menu_title') }}">←</a>
            <div class="qr-brand">
                <img src="{{ asset('images/LogoAmpu.jpeg') }}" alt="AmpuCoffe" class="qr-brand-logo">
                <div>
                    <div class="qr-brand-name">Ampu<span>Coffe</span></div>
                    <div class="qr-brand-sub">{{ __('ui.qr_status_title') }}</div>
                </div>
            </div>
            <span class="qr-table-pill">{{ __('ui.qr_table_badge', ['number' => $table->table_number]) }}</span>
        </div>
    </header>

    @php
        $step = match ($order->status) {
            'paid' => 1,
            'processing', 'ready' => 2,
            'completed' => 3,
            default => 0,
        };
        $hintKey = match ($order->status) {
            'paid' => 'qr_status_paid_hint',
            'processing', 'ready' => 'qr_status_processing_hint',
            'completed' => 'qr_status_completed_hint',
            'cancelled' => 'qr_status_cancelled_hint',
            default => 'qr_status_waiting_hint',
        };
    @endphp

    <main class="qr-subpage-content" data-qr-poll-url="{{ route('qr.order-status', ['token' => $token, 'orderNumber' => $order->order_number, 't' => request()->query('t')]) }}" data-qr-step="{{ $step }}" data-qr-hints="{{ json_encode([
        '0' => __('ui.qr_status_waiting_hint'),
        '1' => __('ui.qr_status_paid_hint'),
        '2' => __('ui.qr_status_processing_hint'),
        '3' => __('ui.qr_status_completed_hint'),
        'cancelled' => __('ui.qr_status_cancelled_hint'),
    ]) }}">
        <section class="qr-panel qr-status-hero">
            <div class="qr-status-eyebrow">{{ __('ui.qr_order_number') }}</div>
            <div class="qr-status-number">{{ $order->order_number }}</div>
            <div class="qr-status-meta">
                <span>{{ __('ui.qr_table_badge', ['number' => $order->table_number ?: $table->table_number]) }}</span>
                <span>·</span>
                <span>{{ $order->payment_method === 'cash' ? __('ui.qr_pay_cash') : __('ui.qr_pay_qris') }}</span>
                <span>·</span>
                <strong>{{ \App\Services\QrOrderService::rupiah((float) $order->total_amount) }}</strong>
            </div>
        </section>

        <section class="qr-panel">
            <div class="qr-steps" id="qr-steps">
                <div class="qr-step {{ $step >= 1 ? 'is-done' : '' }} {{ $step === 1 ? 'is-current' : '' }}" data-step="1">
                    <span class="qr-step-dot">1</span>
                    <span class="qr-step-label">{{ __('ui.qr_step_received') }}</span>
                </div>
                <div class="qr-step {{ $step >= 2 ? 'is-done' : '' }} {{ $step === 2 ? 'is-current' : '' }}" data-step="2">
                    <span class="qr-step-dot">2</span>
                    <span class="qr-step-label">{{ __('ui.qr_step_processing') }}</span>
                </div>
                <div class="qr-step {{ $step >= 3 ? 'is-done' : '' }} {{ $step === 3 ? 'is-current' : '' }}" data-step="3">
                    <span class="qr-step-dot">3</span>
                    <span class="qr-step-label">{{ __('ui.qr_step_completed') }}</span>
                </div>
            </div>
            <p class="qr-status-hint" id="qr-status-hint">{{ __($hintKey) }}</p>
        </section>

        <section class="qr-panel">
            <h2 class="qr-panel-title">{{ __('ui.qr_order_items') }}</h2>
            @foreach($order->items as $item)
                <div class="qr-checkout-item">
                    <div class="qr-checkout-item-main">
                        <strong>{{ $item->product?->name ?? __('ui.product_unavailable') }} <span class="qr-checkout-qty">× {{ $item->quantity }}</span></strong>
                        @if($item->notes)
                            <div class="qr-checkout-note">{{ $item->notes }}</div>
                        @endif
                    </div>
                    <span class="qr-checkout-price">{{ \App\Services\QrOrderService::rupiah((float) $item->subtotal) }}</span>
                </div>
            @endforeach
        </section>

        <a href="{{ route('qr.table', $token) }}" class="qr-primary-btn qr-submit-btn">{{ __('ui.qr_menu_title') }}</a>
    </main>
</body>
</html>
