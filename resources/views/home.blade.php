@extends('layouts.app')

@section('content')
    <section class="hero-section px-3">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6 reveal">
                    <span class="badge badge-coffee px-3 py-2 rounded-pill mb-4">{{ __('home.hero_badge') }}</span>
                    <h1 class="display-4 fw-bold mb-4">{{ __('home.hero_title') }}</h1>
                    <p class="lead mb-4 text-white-50">{{ __('home.hero_intro') }}</p>
                    <div class="d-flex gap-3 flex-wrap">
                        <a href="{{ route('menu') }}" class="btn btn-primary btn-lg px-4">{{ __('ui.explore_menu') }} <span aria-hidden="true">→</span></a>
                        <a href="#story" class="btn btn-outline-light btn-lg px-4">{{ __('home.our_story') }}</a>
                    </div>
                    <div class="d-flex gap-4 mt-5 text-white-50 small">
                        <span><strong class="text-white">{{ __('home.made_fresh') }}</strong><br>{{ __('home.with_care') }}</span>
                        <span><strong class="text-white">{{ __('home.good_things') }}</strong><br>{{ __('home.coffee_and_beyond') }}</span>
                    </div>
                </div>
                <div class="col-lg-6 reveal reveal-delay-2">
                    <div class="card hero-feature-card home-info-card p-4 p-md-5 rounded-4 shadow-lg">
                        <span class="eyebrow">{{ __('home.good_to_know') }}</span>
                        <h2 class="h3 fw-bold mt-2 mb-4">{{ __('home.plan_moment') }}</h2>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="home-info-tile p-3 rounded-3 h-100">
                                    <div class="eyebrow">{{ __('home.service_hours') }}</div>
                                    <strong class="d-block mt-1">5:00 PM–9:00 PM</strong>
                                    <span class="small">{{ __('home.service_hours_detail') }}</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="home-info-tile p-3 rounded-3 h-100">
                                    <div class="eyebrow">{{ __('home.online_orders') }}</div>
                                    <strong class="d-block mt-1">{{ __('home.order_by') }}</strong>
                                    <span class="small">{{ __('home.online_orders_detail') }}</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="home-info-tile p-3 rounded-3 h-100">
                                    <div class="eyebrow">{{ __('home.pickup_delivery') }}</div>
                                    <strong class="d-block mt-1">{{ __('home.choose_checkout') }}</strong>
                                    <span class="small">{{ __('home.delivery_detail') }}</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="home-info-tile p-3 rounded-3 h-100">
                                    <div class="eyebrow">{{ __('home.shipping_costs') }}</div>
                                    <strong class="d-block mt-1">{{ __('home.buyer_responsibility') }}</strong>
                                    <span class="small">{{ __('home.shipping_detail') }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="home-info-tile mt-3 p-3 rounded-3">
                            <strong>{{ __('home.payment_confirmation') }}</strong> {{ __('home.payment_detail') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-space">
        <div class="container">
            <div class="text-center mb-5 reveal">
                <span class="eyebrow">{{ __('home.pick_mood') }}</span>
                <h2 class="section-title">{{ __('home.variety_title') }}</h2>
                <p class="text-muted mb-0">{{ __('home.variety_intro') }}</p>
            </div>
            <div class="row g-4">
                @foreach($categories as $category)
                    @php
                        $categoryTitle = $category->slug === 'snacks-food'
                            ? __('home.snack_category')
                            : $category->name;
                        $categoryDescription = $category->slug === 'snacks-food'
                            ? __('home.snack_menu_item_detail')
                            : __('home.menu_item_detail');
                        $categoryImage = $category->slug === 'coffee'
                            ? 'https://images.unsplash.com/photo-1442512595331-e89e73853f31?auto=format&fit=crop&w=900&q=80'
                            : ($category->slug === 'non-coffee'
                                ? 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?auto=format&fit=crop&w=900&q=80'
                                : ($category->slug === 'snacks-food'
                                    ? 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?auto=format&fit=crop&w=900&q=80'
                                    : 'https://images.unsplash.com/photo-1498837167922-ddd27525d352?auto=format&fit=crop&w=900&q=80'));
                    @endphp
                    <div class="col-md-4 reveal">
                        <div class="card category-card h-100">
                            <img src="{{ $categoryImage }}" alt="{{ $categoryTitle }}">
                            <div class="card-body d-flex align-items-center justify-content-between gap-3">
                                <div>
                                    <h5 class="card-title fw-bold mb-1">{{ $categoryTitle }}</h5>
                                    <p class="card-text text-muted small mb-0">{{ $categoryDescription }}</p>
                                </div>
                                <a href="{{ route('menu', ['category' => $category->slug]) }}" class="btn btn-sm btn-outline-primary rounded-circle" aria-label="View {{ $categoryTitle }} menu">→</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section-space bg-white">
        <div class="container">
            <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-3">
                <div>
                    <span class="eyebrow">{{ __('home.favorites') }}</span>
                    <h2 class="section-title mb-0">{{ __('home.neighborhood_favorites') }}</h2>
                </div>
                <a href="{{ route('menu') }}" class="btn btn-primary">{{ __('home.see_all_menu') }}</a>
            </div>

            <div class="row g-4">
                @foreach($featuredProducts as $product)
                    <div class="col-md-3">
                        <div class="card product-card h-100">
                            <img src="{{ $product->image_url ?? 'https://images.unsplash.com/photo-1511920170033-f8396924c348?auto=format&fit=crop&w=900&q=80' }}" alt="{{ $product->name }}">
                            <div class="card-body d-flex flex-column">
                                <span class="badge badge-coffee align-self-start mb-2">{{ $product->category->name ?? 'Featured' }}</span>
                                <h5 class="card-title">{{ $product->name }}</h5>
                                <p class="card-text text-muted small">{{ Str::limit($product->description ?? 'A delicious crafted drink from AmpuCoffe.', 100) }}</p>
                                <span class="small text-success fw-semibold mb-2">{{ __('home.available') }}</span>
                                <div class="mt-auto d-flex justify-content-between align-items-center">
                                    <span class="product-price">Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                                    <a href="{{ route('product.show', $product->slug) }}" class="btn btn-sm btn-primary">{{ __('home.details') }}</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section id="story" class="section-space">
        <div class="container">
            <div class="row g-4 align-items-center">
                <div class="col-lg-6">
                    <img src="https://images.unsplash.com/photo-1442512595331-e89e73853f31?auto=format&fit=crop&w=1000&q=80" class="img-fluid rounded-4 shadow" alt="Coffee shop atmosphere">
                </div>
                <div class="col-lg-6">
                    <span class="eyebrow">{{ __('home.place_to_home') }}</span>
                    <h2 class="section-title">{{ __('home.story_title') }}</h2>
                    <p class="text-muted mb-4">{{ __('home.story_intro') }}</p>
                    <div class="d-flex gap-3 align-items-start mb-3">
                        <span class="badge badge-coffee rounded-circle p-2">01</span>
                        <div><strong>{{ __('home.made_fresh_always') }}</strong><p class="text-muted mb-0">{{ __('home.fresh_detail') }}</p></div>
                    </div>
                    <div class="d-flex gap-3 align-items-start">
                        <span class="badge badge-coffee rounded-circle p-2">02</span>
                        <div><strong>{{ __('home.warm_welcome') }}</strong><p class="text-muted mb-0">{{ __('home.welcome_detail') }}</p></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="promos" class="pb-5">
        <div class="container">
            <div class="promo-band p-4 p-md-5">
                <div class="row align-items-center position-relative" style="z-index:1;">
                    <div class="col-lg-8">
                        <span class="eyebrow">{{ __('home.make_moment') }}</span>
                        <h2 class="display-6 fw-bold mt-2 mb-3">{{ __('home.next_favorite') }}</h2>
                        <p class="text-white-50 mb-lg-0">{{ __('home.promo_intro') }}</p>
                    </div>
                    <div class="col-lg-4 text-lg-end mt-4 mt-lg-0">
                        <a href="{{ route('menu') }}" class="btn btn-light btn-lg text-coffee">{{ __('home.order_something') }} <span aria-hidden="true">→</span></a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="contact" class="py-5">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <span class="eyebrow">{{ __('home.come_hello') }}</span>
                    <h2 class="section-title mb-2">{{ __('home.seat_waiting') }}</h2>
                    <p class="text-muted mb-0">{{ __('home.contact_intro') }}</p>
                </div>
                <div class="col-lg-5 text-lg-end">
                    <a href="{{ route('menu') }}" class="btn btn-primary btn-lg">{{ __('home.find_cup') }}</a>
                </div>
            </div>
        </div>
    </section>
@endsection
