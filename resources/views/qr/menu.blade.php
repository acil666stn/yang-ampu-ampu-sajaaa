<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#2c1d17">
    <title>AmpuCoffe · {{ __('ui.qr_table_badge', ['number' => $table->table_number]) }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/LogoAmpu.jpeg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="qr-page" data-qr-update-template="{{ route('qr.cart.update', [$token, '__INDEX__']) }}" data-qr-note-template="{{ route('qr.cart.note', [$token, '__INDEX__']) }}" data-qr-summary-template="{{ __('ui.qr_cart_bar_items') }}">
    <header class="qr-topbar sticky-top">
        <div class="qr-topbar-main">
            <div class="qr-brand">
                <img src="{{ asset('images/LogoAmpu.jpeg') }}" alt="AmpuCoffe" class="qr-brand-logo">
                <div>
                    <div class="qr-brand-name">Ampu<span>Coffe</span></div>
                    <div class="qr-brand-sub">{{ __('ui.qr_menu_subtitle') }}</div>
                </div>
            </div>
            <span class="qr-table-pill">{{ __('ui.qr_table_badge', ['number' => $table->table_number]) }}</span>
        </div>
        <form method="GET" action="{{ route('qr.table', $token) }}" class="qr-search-form" role="search">
            <span class="qr-search-icon" aria-hidden="true">⌕</span>
            <input type="search" name="q" value="{{ $menu['search'] }}" placeholder="{{ __('ui.qr_search_placeholder') }}" aria-label="{{ __('ui.qr_search_placeholder') }}" class="qr-search-input">
            @if($menu['search'] !== '')
                <a href="{{ route('qr.table', $token) }}" class="qr-search-clear" aria-label="{{ __('ui.clear_search') }}">×</a>
            @endif
        </form>
    </header>

    @if(session('error'))
        <div class="qr-alert qr-alert-error">{{ session('error') }}</div>
    @endif

    @if(count($menu['groups']) === 0)
        <div class="qr-empty-menu">
            <div class="qr-empty-icon" aria-hidden="true">☕</div>
            <h2>{{ __('ui.nothing_menu') }}</h2>
            <p>{{ $menu['search'] !== '' ? __('ui.try_search') : __('ui.nothing_menu') }}</p>
            @if($menu['search'] !== '')
                <a href="{{ route('qr.table', $token) }}" class="btn qr-primary-btn">{{ __('ui.show_full_menu') }}</a>
            @endif
        </div>
    @else
        <nav class="qr-tabs" aria-label="{{ __('ui.category') }}">
            @foreach($menu['groups'] as $group)
                <a href="#qr-cat-{{ $group['id'] }}" class="qr-tab">{{ $group['name'] }}</a>
            @endforeach
        </nav>

        <main class="qr-menu-content">
            @foreach($menu['groups'] as $group)
                <section id="qr-cat-{{ $group['id'] }}" class="qr-category">
                    <h2 class="qr-category-title">{{ $group['name'] }}</h2>
                    <div class="qr-item-list">
                        @foreach($group['products'] as $product)
                            @php
                                $line = collect($cart['items'])->firstWhere('product_id', $product->id);
                                $soldOut = ! $product->is_active || $product->stock_quantity < 1;
                            @endphp
                            <article class="qr-item {{ $soldOut ? 'is-sold-out' : '' }}" data-product-id="{{ $product->id }}" data-stock="{{ $product->stock_quantity }}">
                                <div class="qr-item-media">
                                    @if($product->image_url)
                                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy">
                                    @else
                                        <span class="qr-item-placeholder" aria-hidden="true">☕</span>
                                    @endif
                                    @if($soldOut)
                                        <span class="qr-sold-out-tag">{{ __('ui.qr_sold_out') }}</span>
                                    @endif
                                </div>
                                <div class="qr-item-body">
                                    <h3 class="qr-item-name">{{ $product->name }}</h3>
                                    @if($product->description)
                                        <p class="qr-item-desc">{{ $product->description }}</p>
                                    @endif
                                    <div class="qr-item-bottom">
                                        <strong class="qr-item-price">{{ \App\Services\QrOrderService::rupiah((float) $product->price) }}</strong>
                                        @if($soldOut)
                                            <span class="qr-sold-out-text">{{ __('ui.qr_sold_out') }}</span>
                                        @elseif($line)
                                            <div class="qr-stepper" data-qr-stepper data-index="{{ $line['index'] }}">
                                                <button type="button" class="qr-step-btn" data-qr-qty="{{ $line['quantity'] - 1 }}" aria-label="Kurangi jumlah">−</button>
                                                <span class="qr-step-value">{{ $line['quantity'] }}</span>
                                                <button type="button" class="qr-step-btn" data-qr-qty="{{ min($line['quantity'] + 1, $product->stock_quantity) }}" {{ $line['quantity'] >= $product->stock_quantity ? 'disabled' : '' }} aria-label="Tambah jumlah">+</button>
                                            </div>
                                        @else
                                            <form method="POST" action="{{ route('qr.cart.add', $token) }}" class="qr-add-form">
                                                @csrf
                                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                                <input type="hidden" name="quantity" value="1">
                                                <button type="submit" class="qr-add-btn">{{ __('ui.qr_add') }}</button>
                                            </form>
                                        @endif
                                    </div>
                                    @if($line && ! $soldOut)
                                        <form method="POST" action="{{ route('qr.cart.note', [$token, $line['index']]) }}" class="qr-note-form" data-qr-note-form>
                                            @csrf
                                            <input type="text" name="note" value="{{ $line['note'] }}" maxlength="200" placeholder="{{ __('ui.qr_note_placeholder') }}" aria-label="{{ __('ui.qr_note_label') }}" class="qr-note-input">
                                        </form>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </main>
    @endif

    <div class="qr-cart-bar">
        <div class="qr-cart-bar-info">
            <span class="qr-cart-bar-label">{{ __('ui.cart') }}</span>
            <strong id="qr-cart-summary">{{ __('ui.qr_cart_bar_items', ['count' => $cart['item_count'], 'total' => \App\Services\QrOrderService::rupiah((float) $cart['total'])]) }}</strong>
        </div>
        <a href="{{ $cart['item_count'] > 0 ? route('qr.checkout', $token) : '#' }}" id="qr-cart-link" class="qr-cart-cta {{ $cart['item_count'] > 0 ? '' : 'is-disabled' }}" @if($cart['item_count'] === 0) aria-disabled="true" tabindex="-1" @endif>
            {{ __('ui.qr_view_order') }}
        </a>
    </div>
    <div class="qr-toast" id="qr-toast" role="status" aria-live="polite"></div>
</body>
</html>
