@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <span class="eyebrow">{{ __('ui.admin_cashier') }}</span>
                <h1 class="fw-bold mb-0">{{ __('ui.in_store_cash_register') }}</h1>
                <p class="text-muted mb-0">{{ __('ui.record_counter_orders') }}</p>
            </div>
            <a href="{{ route('cashier.pos') }}" class="btn btn-outline-primary">{{ __('ui.back_to_dashboard') }}</a>
        </div>

        <section class="alert alert-info mb-4"
            data-cashier-qr-notifications
            data-poll-url="{{ route('cashier.qr-orders.poll') }}"
            data-title-new="{{ __('ui.cashier_qr_new_order') }}"
            data-title-paid="{{ __('ui.cashier_qr_payment_confirmed') }}"
            data-message-template="{{ __('ui.cashier_qr_notification_message', ['table' => ':table', 'order' => ':order', 'customer' => ':customer']) }}"
            data-error-message="{{ __('ui.cashier_qr_notification_error') }}"
            role="region"
            aria-live="polite"
            aria-relevant="additions text"
            hidden>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <strong>{{ __('ui.cashier_qr_notification_title') }}</strong>
                <a class="alert-link" href="{{ route('cashier.qr-orders') }}">{{ __('ui.cashier_qr_open_orders') }}</a>
            </div>
            <ul class="mb-0 mt-2" data-cashier-qr-notification-list></ul>
            <p class="mb-0 mt-2 small" data-cashier-qr-notification-error hidden></p>
        </section>

        @if($errors->any())
            <div class="alert alert-danger">
                <div class="fw-semibold">{{ __('ui.sale_failed') }}</div>
                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('cashier.pos.store') }}" class="row g-4" data-pos-form
            data-i18n-choose-menu-item="{{ __('ui.choose_menu_item') }}"
            data-i18n-select-stock-item="{{ __('ui.select_stock_item') }}"
            data-i18n-not-enough-stock="{{ __('ui.not_enough_stock') }}"
            data-i18n-only-items-available="{{ __('ui.only_items_available', ['count' => ':count']) }}"
            data-i18n-quantity="{{ __('ui.quantity') }}"
            data-i18n-remove-item="{{ __('ui.remove_item') }}"
            data-i18n-each="{{ __('ui.each') }}"
            data-i18n-empty-sale="{{ __('ui.empty_sale') }}"
            data-i18n-add-product-before-sale="{{ __('ui.add_product_before_sale') }}">
            @csrf
            <div class="col-lg-7">
                <div class="card summary-card p-4 p-md-5 mb-4">
                    <span class="eyebrow">{{ __('ui.start_sale') }}</span>
                    <h2 class="h4 fw-bold mt-2">{{ __('ui.customer_menu') }}</h2>
                    <label class="form-label" for="pos-customer-name">{{ __('ui.customer_name') }}</label>
                    <input class="form-control mb-3" id="pos-customer-name" name="customer_name" value="{{ old('customer_name', __('ui.walk_in_customer')) }}" maxlength="150" required>
                    <label class="form-label" for="pos-order-type">{{ __('ui.qr_cashier_order_type') }}</label>
                    <select class="form-select mb-4" id="pos-order-type" name="order_type">
                        <option value="pos" @selected(old('order_type', 'pos') === 'pos')>{{ __('ui.qr_type_pos') }}</option>
                        <option value="dine_in" @selected(old('order_type') === 'dine_in')>{{ __('ui.qr_dine_in') }}</option>
                        <option value="take_away" @selected(old('order_type') === 'take_away')>{{ __('ui.qr_take_away') }}</option>
                    </select>

                    <label class="form-label" for="pos-product-select">{{ __('ui.add_in_stock_item') }}</label>
                    <div class="d-flex flex-column flex-sm-row gap-2 mb-4">
                        <select class="form-select" id="pos-product-select" data-pos-product-select>
                            <option value="">{{ __('ui.choose_product') }}</option>
                            @foreach($categories as $category)
                                @if($category->products->isNotEmpty())
                                    <optgroup label="{{ $category->name }}">
                                        @foreach($category->products as $product)
                                            <option value="{{ $product->id }}" data-name="{{ $product->name }}" data-price="{{ $product->price }}" data-stock="{{ $product->stock_quantity }}">
                                                {{ $product->name }} — Rp{{ number_format($product->price, 0, ',', '.') }} ({{ __('ui.stock_count', ['count' => $product->stock_quantity]) }})
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            @endforeach
                        </select>
                        <button class="btn btn-primary flex-shrink-0" type="button" data-pos-add-item>{{ __('ui.add_item') }}</button>
                    </div>

                    <div class="pos-lines-header d-none d-sm-grid">
                        <span>{{ __('ui.item') }}</span><span>{{ __('ui.qty') }}</span><span>{{ __('ui.total') }}</span><span></span>
                    </div>
                    <div data-pos-items class="pos-lines">
                        <div class="empty-state py-4" data-pos-empty>
                            <div class="empty-state-icon">☕</div>
                            <p class="text-muted mb-0">{{ __('ui.add_products_to_sale') }}</p>
                        </div>
                    </div>
                </div>

                <div class="card summary-card p-4 p-md-5">
                    <span class="eyebrow">{{ __('ui.payment') }}</span>
                    <h2 class="h4 fw-bold mt-2">{{ __('ui.choose_payment_method') }}</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="payment-choice w-100">
                                <input type="radio" name="payment_method" value="qris" @checked(old('payment_method') === 'qris') required>
                                <span><strong>{{ __('ui.paid_qr_code') }}</strong><small class="d-block text-muted">{{ __('ui.paid_in_person') }}</small></span>
                            </label>
                        </div>
                        <div class="col-md-6">
                            <label class="payment-choice w-100">
                                <input type="radio" name="payment_method" value="cash" @checked(old('payment_method', 'cash') === 'cash') required>
                                <span><strong>{{ __('ui.in_store_payment') }}</strong><small class="d-block text-muted">{{ __('ui.cash_received_recorded') }}</small></span>
                            </label>
                        </div>
                    </div>
                    <div class="row g-3 mt-2">
                        <div class="col-md-6">
                            <label class="form-label" for="pos-amount-received">{{ __('ui.cash_received_rp') }}</label>
                            <input class="form-control" id="pos-amount-received" name="amount_received" type="number" min="0" step="1" value="{{ old('amount_received') }}" data-pos-received>
                            <div class="form-text">{{ __('ui.cash_payment_help') }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="pos-discount">{{ __('ui.discount_rp') }}</label>
                            <input class="form-control" id="pos-discount" name="discount_amount" type="number" min="0" step="1" value="{{ old('discount_amount', 0) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="pos-tax-rate">{{ __('ui.vat_tax_percent') }}</label>
                            <input class="form-control" id="pos-tax-rate" name="tax_rate" type="number" min="0" max="100" step="0.01" value="{{ old('tax_rate', 0) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="pos-notes">{{ __('ui.notes_optional') }}</label>
                            <input class="form-control" id="pos-notes" name="notes" value="{{ old('notes') }}" maxlength="255">
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card summary-card p-4 p-md-5 pos-summary">
                    <span class="eyebrow">{{ __('ui.sale_summary') }}</span>
                    <h2 class="h4 fw-bold mt-2 mb-4">{{ __('ui.review_before_payment') }}</h2>
                    <div class="pos-total-row"><span>{{ __('ui.subtotal') }}</span><strong data-pos-subtotal>Rp 0</strong></div>
                    <div class="pos-total-row"><span>{{ __('ui.discount') }}</span><strong data-pos-discount>− Rp 0</strong></div>
                    <div class="pos-total-row"><span>{{ __('ui.tax') }}</span><strong data-pos-tax>Rp 0</strong></div>
                    <div class="pos-total-row"><span>{{ __('ui.cash_rounding') }}</span><strong data-pos-rounding>+ Rp 0</strong></div>
                    <div class="pos-total-row pos-grand-total"><span>{{ __('ui.total_due') }}</span><strong data-pos-total>Rp 0</strong></div>
                    <div class="pos-total-row"><span>{{ __('ui.change') }}</span><strong data-pos-change>Rp 0</strong></div>
                    <button class="btn btn-primary btn-lg w-100 mt-4" type="submit">{{ __('ui.complete_sale_receipt') }}</button>
                    <p class="small text-muted text-center mt-3 mb-0">{{ __('ui.sale_stock_payment_help') }}</p>
                </div>
            </div>
        </form>
    </div>
@endsection
