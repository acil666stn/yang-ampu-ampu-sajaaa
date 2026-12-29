@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="row justify-content-center g-4">
            <div class="col-lg-7">
                <div class="card summary-card p-4 p-md-5">
                    <span class="eyebrow">{{ __('ui.secure_checkout') }}</span>
                    <h1 class="h2 fw-bold mt-2">{{ __('ui.pay_with_qris') }}</h1>
                    <p class="text-muted">{{ __('ui.order_number', ['number' => $order->order_number]) }} · {{ __('ui.total') }} <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong></p>

                    @if($order->payment->payment_status === 'pending')
                        @if($proofSubmitted)
                            <div class="alert alert-success">
                                {{ __('ui.receipt_uploaded_waiting') }}
                            </div>
                        @else
                            <div class="qris-payment-panel text-center p-4 rounded-4 mb-4">
                                @if($qrImageAvailable)
                                    <img src="{{ asset($qrImagePath) }}" alt="{{ __('ui.qris_image_alt') }}" class="img-fluid qris-payment-image mb-3">
                                    <p class="mb-0">{{ __('ui.scan_qris') }}</p>
                                @else
                                    <div class="empty-state-icon mb-3" aria-hidden="true">▦</div>
                                    <h2 class="h5 fw-bold">{{ __('ui.qris_image_missing') }}</h2>
                                    <p class="text-muted mb-0">{{ __('ui.qris_setup_help') }} <code>public/{{ $qrImagePath }}</code>, {{ __('ui.refresh_page') }}</p>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('checkout.payment-proof', $order) }}" enctype="multipart/form-data" class="row g-3" data-shipping-address-form data-profile-address="{{ $order->customer?->customerProfile?->address ?? '' }}">
                                @csrf
                                <div class="col-12" data-contact-source-group>
                                    <label class="form-label fw-semibold">{{ __('ui.whatsapp_number') }}</label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="whatsapp_source" id="whatsapp-profile" value="profile" @checked(old('whatsapp_source', 'profile') === 'profile') data-contact-source>
                                        <label class="form-check-label" for="whatsapp-profile">{{ __('ui.use_profile_whatsapp', ['number' => $order->customer?->phone]) }}</label>
                                    </div>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="radio" name="whatsapp_source" id="whatsapp-other" value="other" @checked(old('whatsapp_source') === 'other') data-contact-source>
                                        <label class="form-check-label" for="whatsapp-other">{{ __('ui.use_another_whatsapp') }}</label>
                                    </div>
                                    <div data-contact-other>
                                        <input id="customer_whatsapp" name="customer_whatsapp" class="form-control" type="tel" value="{{ old('whatsapp_source') === 'other' ? old('customer_whatsapp') : '' }}" placeholder="08xxxxxxxxxx" data-contact-input>
                                    </div>
                                    @error('customer_whatsapp')<div class="form-error">{{ $message }}</div>@enderror
                                    @error('whatsapp_source')<div class="form-error">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12" data-contact-source-group>
                                    <label class="form-label fw-semibold">{{ __('ui.email_address') }}</label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="email_source" id="email-profile" value="profile" @checked(old('email_source', 'profile') === 'profile') data-contact-source>
                                        <label class="form-check-label" for="email-profile">{{ __('ui.use_profile_email', ['email' => $order->customer?->email]) }}</label>
                                    </div>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="radio" name="email_source" id="email-other" value="other" @checked(old('email_source') === 'other') data-contact-source>
                                        <label class="form-check-label" for="email-other">{{ __('ui.use_another_email') }}</label>
                                    </div>
                                    <div data-contact-other>
                                        <input id="customer_email" name="customer_email" class="form-control" type="email" value="{{ old('email_source') === 'other' ? old('customer_email') : '' }}" placeholder="you@example.com" data-contact-input>
                                    </div>
                                    @error('customer_email')<div class="form-error">{{ $message }}</div>@enderror
                                    @error('email_source')<div class="form-error">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label for="shipping_method" class="form-label fw-semibold">{{ __('ui.shipping_method') }}</label>
                                    <select id="shipping_method" name="shipping_method" class="form-select" data-shipping-method required>
                                        <option value="">{{ __('ui.choose_shipping') }}</option>
                                        <option value="pickup" @selected(old('shipping_method') === 'pickup')>{{ __('ui.pickup') }}</option>
                                        <option value="delivery" @selected(old('shipping_method') === 'delivery')>{{ __('ui.delivery') }}</option>
                                        <option value="courier" @selected(old('shipping_method') === 'courier')>{{ __('ui.courier_expedition') }}</option>
                                    </select>
                                    @error('shipping_method')<div class="form-error">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12" data-shipping-address-options>
                                    <label class="form-label fw-semibold">{{ __('ui.delivery_address') }}</label>
                                    @if(filled($order->customer?->customerProfile?->address))
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="radio" name="shipping_address_source" id="shipping-address-profile" value="profile" @checked(old('shipping_address_source', 'profile') === 'profile') data-address-source>
                                            <label class="form-check-label" for="shipping-address-profile">{{ __('ui.use_profile_address') }}</label>
                                            <div class="small text-muted ms-4">{{ $order->customer->customerProfile->address }}</div>
                                        </div>
                                    @endif
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="radio" name="shipping_address_source" id="shipping-address-other" value="other" @checked(old('shipping_address_source', filled($order->customer?->customerProfile?->address) ? 'profile' : 'other') === 'other') data-address-source>
                                        <label class="form-check-label" for="shipping-address-other">{{ __('ui.use_another_address') }}</label>
                                    </div>
                                    <div class="ms-4" data-other-address-container>
                                        <label for="shipping_details" class="form-label fw-semibold">{{ __('ui.shipping_details') }}</label>
                                        <textarea id="shipping_details" name="shipping_details" class="form-control" rows="3" placeholder="{{ __('ui.shipping_details_placeholder') }}" data-other-address>{{ old('shipping_address_source') === 'other' || ! filled($order->customer?->customerProfile?->address) ? old('shipping_details') : '' }}</textarea>
                                    </div>
                                    <div class="form-text">{{ __('ui.shipping_cost_buyer') }}</div>
                                    @error('shipping_address_source')<div class="form-error">{{ $message }}</div>@enderror
                                    @error('shipping_details')<div class="form-error">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label for="notes" class="form-label fw-semibold">{{ __('ui.additional_notes') }}</label>
                                    <textarea id="notes" name="notes" class="form-control" rows="3" placeholder="{{ __('ui.notes_placeholder') }}">{{ old('notes') }}</textarea>
                                    @error('notes')<div class="form-error">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label for="proof_image" class="form-label fw-semibold">{{ __('ui.upload_transfer_receipt') }}</label>
                                    <input id="proof_image" name="proof_image" class="form-control" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                                    <div class="form-text">{{ __('ui.image_file_types') }}</div>
                                    @error('proof_image')<div class="form-error">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary btn-lg w-100 mt-2" @disabled(! $qrImageAvailable)>{{ __('ui.upload_receipt_review') }}</button>
                                    @if(! $qrImageAvailable)
                                        <div class="form-text text-center mt-2">{{ __('ui.qris_upload_enabled_later') }}</div>
                                    @endif
                                </div>
                            </form>
                        @endif
                    @else
                        <div class="alert alert-info mb-0">
                            {{ __('ui.payment_status') }}: <strong class="text-capitalize">{{ __('ui.status_'.$order->payment->payment_status) }}</strong>.
                            {{ __('ui.check_order_history') }}
                        </div>
                    @endif

                    <a href="{{ route('dashboard') }}" class="btn btn-link text-coffee mt-3">{{ __('ui.back_to_my_orders') }}</a>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="cart-summary">
                    <span class="eyebrow">{{ __('ui.order_summary') }}</span>
                    <h2 class="h4 fw-bold mt-2 mb-3">{{ __('ui.your_order') }}</h2>
                    @foreach($order->items as $item)
                        <div class="d-flex justify-content-between align-items-center order-row">
                            <div>
                                <div class="fw-semibold">{{ $item->product->name }}</div>
                                <small class="text-muted">{{ $item->quantity }} × Rp {{ number_format($item->unit_price, 0, ',', '.') }}</small>
                            </div>
                            <div class="fw-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</div>
                        </div>
                    @endforeach
                    <div class="d-flex justify-content-between fw-bold fs-5 mt-3">
                        <span>{{ __('ui.total') }}</span>
                        <span>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
