@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-8">
                <span class="eyebrow">{{ __('ui.almost_yours') }}</span>
                <h1 class="fw-bold mb-4">{{ __('ui.your_cart') }}</h1>

                @if($cart && $cart->items->count())
                    @foreach($cart->items as $item)
                        <div class="card summary-card mb-3">
                            <div class="card-body">
                                <div class="row align-items-center g-3">
                                    <div class="col-md-3">
                                        <img src="{{ $item->product->image_url ?? 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=900&q=80' }}" alt="{{ $item->product->name }}" class="img-fluid rounded-3" style="height: 120px; object-fit: cover; width: 100%;">
                                    </div>
                                    <div class="col-md-5">
                                        <h5 class="fw-bold mb-1">{{ $item->product->name }}</h5>
                                        <p class="text-muted mb-2">Rp {{ number_format($item->unit_price, 0, ',', '.') }} {{ __('ui.item_each') }}</p>
                                        <form method="POST" action="{{ route('cart.update', $item) }}" class="d-flex align-items-center gap-2">
                                            @csrf
                                            <label for="qty-{{ $item->id }}" class="small fw-semibold">{{ __('ui.quantity_short') }}</label>
                                            <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" class="form-control" style="max-width:110px;" id="qty-{{ $item->id }}">
                                            <button type="submit" class="btn btn-sm btn-outline-primary">{{ __('ui.update') }}</button>
                                        </form>
                                    </div>
                                    <div class="col-md-2 text-center">
                                        <p class="fw-bold mb-0">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</p>
                                    </div>
                                    <div class="col-md-2 text-end">
                                        <form method="POST" action="{{ route('cart.remove', $item) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-danger btn-sm">{{ __('ui.remove') }}</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="empty-state">
                        <div class="empty-state-icon">☕</div>
                        <h3 class="h5 fw-bold">{{ __('ui.next_favorite_waiting') }}</h3>
                        <p class="text-muted">{{ __('ui.empty_cart') }}</p>
                        <a href="{{ route('menu') }}" class="btn btn-primary">{{ __('ui.explore_menu') }}</a>
                    </div>
                @endif
            </div>

            <div class="col-lg-4">
                <div class="cart-summary">
                    <span class="eyebrow">{{ __('ui.happy_total') }}</span>
                    <h4 class="fw-bold mt-2 mb-3">{{ __('ui.order_summary') }}</h4>
                    <div class="d-flex justify-content-between mb-2">
                        <span>{{ __('ui.items') }}</span>
                        <span>{{ $cart?->total_items ?? 0 }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>{{ __('ui.subtotal') }}</span>
                        <span>Rp {{ number_format($cart?->total_amount ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>{{ __('ui.tax_service') }}</span>
                        <span>{{ __('ui.included') }}</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold fs-5">
                        <span>{{ __('ui.total') }}</span>
                        <span>Rp {{ number_format($cart?->total_amount ?? 0, 0, ',', '.') }}</span>
                    </div>
                    @if($cart && $cart->items->count())
                        <a href="{{ route('checkout.index') }}" class="btn btn-primary w-100 mt-4">{{ __('ui.proceed_checkout') }}</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
