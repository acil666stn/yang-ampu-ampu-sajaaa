@extends('layouts.app')

@section('content')
    <div class="page-banner">
        <div class="container">
            <span class="eyebrow">{{ __('ui.good_things_brewing') }}</span>
            <h1 class="display-6 fw-bold mt-2 mb-2">{{ __('ui.the_menu') }}</h1>
            <p class="mb-0 text-white-50">{{ __('ui.menu_intro') }}</p>
        </div>
    </div>

    <div class="container py-5">
        <div class="row g-4 mb-4">
            <div class="col-lg-3">
                <div class="card summary-card filter-card p-3 p-lg-4">
                    <h5 class="fw-bold mb-1">{{ __('ui.find_your_kind') }}</h5>
                    <p class="small text-muted mb-3">{{ __('ui.browse_sounds_good') }}</p>
                    <div class="d-grid gap-2">
                        <a href="{{ route('menu') }}" class="btn {{ !request('category') ? 'btn-primary' : 'btn-outline-primary' }} btn-sm">{{ __('ui.all_items') }}</a>
                        @foreach($categories as $category)
                            <a href="{{ route('menu', ['category' => $category->slug]) }}" class="btn {{ request('category') === $category->slug ? 'btn-primary' : 'btn-outline-primary' }} btn-sm">
                                {{ $category->name }}
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="col-lg-9">
                <form method="GET" action="{{ route('menu') }}" class="row g-3 mb-4">
                    <div class="col-md-9">
                        <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-lg" placeholder="{{ __('ui.search_craving') }}" aria-label="{{ __('ui.search_menu_items') }}">
                    </div>
                    @if(request('category'))
                        <input type="hidden" name="category" value="{{ request('category') }}">
                    @endif
                    <div class="col-md-3 d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">{{ __('ui.find_it') }} <span aria-hidden="true">→</span></button>
                    </div>
                </form>

                <div class="row g-4">
                    @forelse($products as $product)
                        <div class="col-md-6 col-xl-4">
                            <div class="card product-card h-100">
                                <img src="{{ $product->image_url ?? 'https://images.unsplash.com/photo-1498804103079-a4f7ad0a4f83?auto=format&fit=crop&w=900&q=80' }}" alt="{{ $product->name }}">
                                <div class="card-body d-flex flex-column">
                                    <span class="badge badge-coffee align-self-start mb-2">{{ $product->category->name ?? __('ui.menu') }}</span>
                                    <h5 class="card-title">{{ $product->name }}</h5>
                                    <p class="card-text text-muted small">{{ Str::limit($product->description ?? __('ui.fresh_menu_item'), 100) }}</p>
                                    <span class="small text-success fw-semibold">{{ __('ui.availability_available') }}</span>
                                    <div class="mt-auto pt-3 border-top d-flex flex-column align-items-stretch gap-3">
                                        <span class="product-price">
                                            @if($product->price === null)
                                                ASK?
                                            @else
                                                Rp{{ number_format($product->price, 0, ',', '.') }}
                                            @endif
                                        </span>
                                        <div class="d-flex gap-2 menu-product-actions">
                                            <a href="{{ route('product.show', $product->slug) }}" class="btn btn-outline-primary btn-sm flex-fill">{{ __('ui.view') }}</a>
                                            @auth
                                                @if($product->price !== null)
                                                <form method="POST" action="{{ route('cart.add', $product) }}" class="flex-fill m-0">
                                                    @csrf
                                                    <input type="hidden" name="quantity" value="1">
                                                    <button type="submit" class="btn btn-primary btn-sm w-100">{{ __('ui.add') }}</button>
                                                </form>
                                                @endif
                                            @endauth
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="empty-state">
                                <div class="empty-state-icon">⌕</div>
                                <h3 class="h5 fw-bold">{{ __('ui.nothing_menu') }}</h3>
                                <p class="text-muted">{{ __('ui.try_search') }}</p>
                                <a href="{{ route('menu') }}" class="btn btn-outline-primary">{{ __('ui.show_full_menu') }}</a>
                            </div>
                        </div>
                    @endforelse
                </div>

                <div class="mt-4 d-flex justify-content-center">
                    {{ $products->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection
