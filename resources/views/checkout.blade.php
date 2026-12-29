@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card summary-card p-4">
                    <span class="eyebrow">{{ __('ui.last_thing') }}</span>
                    <h2 class="fw-bold mt-2 mb-1">{{ __('ui.make_it_yours') }}</h2>
                    <p class="text-muted mb-4">{{ __('ui.secure_qris_checkout') }}</p>

                    <form method="POST" action="{{ route('checkout.store') }}">
                        @csrf
                        <div class="alert alert-light border mb-4">
                            <strong>{{ __('ui.payment_method_qris') }}</strong>
                            <div class="small text-muted mt-1">{{ __('ui.reserved_verification') }}</div>
                        </div>
                        @unless($qrImageAvailable)
                            <div class="alert alert-warning">{{ __('ui.qris_not_configured') }} <code>public/{{ $qrImagePath }}</code> {{ __('ui.before_placing_order') }}</div>
                        @endunless

                        <div class="mb-3">
                            <label for="notes" class="form-label">{{ __('ui.team_note') }} <span class="text-muted fw-normal">({{ __('ui.optional') }})</span></label>
                            <textarea name="notes" id="notes" class="form-control" rows="4" placeholder="{{ __('ui.order_note_placeholder') }}"></textarea>
                            @error('notes')<div class="form-error">{{ $message }}</div>@enderror
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100" @disabled(! $qrImageAvailable)>{{ __('ui.continue_qris') }} <span aria-hidden="true">→</span></button>
                    </form>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="cart-summary">
                    <span class="eyebrow">{{ __('ui.good_choice') }}</span>
                    <h4 class="fw-bold mt-2 mb-3">{{ __('ui.your_order') }}</h4>
                    @foreach($cart->items as $item)
                        <div class="d-flex justify-content-between align-items-center order-row">
                            <div>
                                <div class="fw-semibold">{{ $item->product->name }}</div>
                                <small class="text-muted">{{ $item->quantity }} x Rp {{ number_format($item->unit_price, 0, ',', '.') }}</small>
                            </div>
                            <div class="fw-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</div>
                        </div>
                    @endforeach

                    <div class="d-flex justify-content-between mt-3">
                        <span>{{ __('ui.subtotal') }}</span>
                        <span>Rp {{ number_format($cart->total_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between mt-2">
                        <span>{{ __('ui.tax_service') }}</span>
                        <span>{{ __('ui.included') }}</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold fs-5">
                        <span>{{ __('ui.total') }}</span>
                        <span>Rp {{ number_format($cart->total_amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
