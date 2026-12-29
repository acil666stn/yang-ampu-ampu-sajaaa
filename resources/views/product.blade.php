@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6">
                <img src="{{ $product->image_url ?? 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=1000&q=80' }}" class="img-fluid rounded-4 shadow" alt="{{ $product->name }}">
            </div>
            <div class="col-lg-6">
                <span class="badge badge-coffee px-3 py-2 rounded-pill mb-3">{{ $product->category->name ?? 'AmpuCoffe' }}</span>
                <h1 class="display-6 fw-bold">{{ $product->name }}</h1>
                <p class="lead text-coffee fw-semibold">
                    @if($product->price === null)
                        {{ __('ui.price_on_request_short') }} <span class="small text-muted">{{ __('ui.contact_current_price') }}</span>
                    @else
                        Rp{{ number_format($product->price, 0, ',', '.') }}
                    @endif
                </p>
                <p class="text-muted">{{ $product->description ?? __('ui.daily_coffee_ritual') }}</p>

                <div class="d-flex gap-3 flex-wrap mb-4">
                    <div class="badge bg-light text-dark px-3 py-2 rounded-pill">{{ __('ui.freshly_prepared') }}</div>
                    @if($product->price !== null)
                        <div class="badge bg-success text-white px-3 py-2 rounded-pill">{{ __('ui.availability_available') }}</div>
                    @else
                        <div class="badge bg-warning text-dark px-3 py-2 rounded-pill">{{ __('ui.price_on_request') }}</div>
                    @endif
                </div>

                @auth
                    @if($product->price !== null)
                        <form method="POST" action="{{ route('cart.add', $product) }}" class="d-flex gap-3 align-items-center">
                            @csrf
                            <label class="fw-semibold" for="quantity">{{ __('ui.quantity') }}</label>
                            <input type="number" id="quantity" name="quantity" class="form-control" value="1" min="1" style="max-width: 100px;">
                            <button type="submit" class="btn btn-primary btn-lg">{{ __('ui.add_to_cart') }}</button>
                        </form>
                    @else
                        <p class="text-muted mb-0">{{ __('ui.ask_staff_price') }}</p>
                    @endif
                @else
                    @if($product->price !== null)
                        <a href="{{ route('login') }}" class="btn btn-primary btn-lg">{{ __('ui.login_to_order') }}</a>
                    @else
                        <p class="text-muted mb-0">{{ __('ui.ask_staff_price') }}</p>
                    @endif
                @endauth
            </div>
        </div>

        <div class="mt-5">
            <span class="eyebrow">{{ __('ui.one_more_good_thing') }}</span>
            <h3 class="fw-bold mb-4">{{ __('ui.you_might_like') }}</h3>
            <div class="row g-4">
                @foreach($related as $item)
                    <div class="col-md-3">
                        <div class="card product-card h-100">
                            <img src="{{ $item->image_url ?? 'https://images.unsplash.com/photo-1517701604599-bb29b565090c?auto=format&fit=crop&w=900&q=80' }}" alt="{{ $item->name }}">
                            <div class="card-body">
                                <h5 class="card-title">{{ $item->name }}</h5>
                                <p class="text-muted small">{{ Str::limit($item->description ?? __('ui.best_seller_item'), 70) }}</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="product-price">
                                        @if($item->price === null)
                                            {{ __('ui.price_on_request_short') }}
                                        @else
                                            Rp{{ number_format($item->price, 0, ',', '.') }}
                                        @endif
                                    </span>
                                    <a href="{{ route('product.show', $item->slug) }}" class="btn btn-sm btn-primary">{{ __('ui.view') }}</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
