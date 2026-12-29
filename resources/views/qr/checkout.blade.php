<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#2c1d17">
    <title>{{ __('ui.qr_checkout_title') }} · AmpuCoffe</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/LogoAmpu.jpeg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="qr-page qr-subpage">
    <header class="qr-topbar sticky-top">
        <div class="qr-topbar-main">
            <a href="{{ route('qr.table', $token) }}" class="qr-back-link" aria-label="{{ __('ui.back_to_orders') }}">←</a>
            <div class="qr-brand">
                <img src="{{ asset('images/LogoAmpu.jpeg') }}" alt="AmpuCoffe" class="qr-brand-logo">
                <div>
                    <div class="qr-brand-name">Ampu<span>Coffe</span></div>
                    <div class="qr-brand-sub">{{ __('ui.qr_checkout_title') }}</div>
                </div>
            </div>
            <span class="qr-table-pill">{{ __('ui.qr_table_badge', ['number' => $table->table_number]) }}</span>
        </div>
    </header>

    <main class="qr-subpage-content">
        @if($errors->any())
            <div class="qr-alert qr-alert-error">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('qr.orders.store', $token) }}" class="qr-checkout-form">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ $checkoutKey }}">

            <section class="qr-panel">
                <h2 class="qr-panel-title">{{ __('ui.qr_order_items') }}</h2>
                <div class="qr-checkout-items">
                    @foreach($cart['items'] as $item)
                        <div class="qr-checkout-item">
                            <div class="qr-checkout-item-main">
                                <strong>{{ $item['name'] }} <span class="qr-checkout-qty">× {{ $item['quantity'] }}</span></strong>
                                @if($item['note'])
                                    <div class="qr-checkout-note">{{ $item['note'] }}</div>
                                @endif
                            </div>
                            <span class="qr-checkout-price">{{ \App\Services\QrOrderService::rupiah((float) $item['subtotal']) }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="qr-checkout-total">
                    <span>{{ __('ui.qr_total_payment') }}</span>
                    <strong>{{ \App\Services\QrOrderService::rupiah((float) $cart['total']) }}</strong>
                </div>
            </section>

            <section class="qr-panel">
                <label for="qr-customer-name" class="qr-panel-title">{{ __('ui.qr_customer_name') }}</label>
                <input id="qr-customer-name" type="text" name="customer_name" required maxlength="150" autocomplete="name" value="{{ old('customer_name') }}" placeholder="{{ __('ui.qr_customer_name_placeholder') }}" class="qr-input">
            </section>

            <section class="qr-panel">
                <h2 class="qr-panel-title">{{ __('ui.qr_payment_title') }}</h2>
                <div class="qr-payment-choices">
                    <label class="qr-payment-choice">
                        <input type="radio" name="payment_method" value="qris" required checked>
                        <span>
                            <strong>{{ __('ui.qr_pay_qris') }}</strong>
                            <small>{{ __('ui.qr_pay_qris_help') }}</small>
                        </span>
                    </label>
                    <label class="qr-payment-choice">
                        <input type="radio" name="payment_method" value="cash">
                        <span>
                            <strong>{{ __('ui.qr_pay_cash') }}</strong>
                            <small>{{ __('ui.qr_pay_cash_help') }}</small>
                        </span>
                    </label>
                </div>
                <p class="qr-payment-hint">{{ __('ui.qr_payment_wait_hint') }}</p>
                @php
                    $qrisImage = trim((string) config('payments.qris_image', 'images/Qris1.jpeg'));
                @endphp
                @if($qrisImage !== '' && file_exists(public_path(ltrim($qrisImage, '/'))))
                    <img src="{{ asset(ltrim($qrisImage, '/')) }}" alt="{{ __('ui.qris_image_alt') }}" class="qr-checkout-qris-image">
                @endif
            </section>

            <button type="submit" class="qr-primary-btn qr-submit-btn">{{ __('ui.qr_place_order') }} · {{ \App\Services\QrOrderService::rupiah((float) $cart['total']) }}</button>
        </form>
    </main>
</body>
</html>
