<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" type="image/jpeg" href="{{ asset('images/LogoAmpu.jpeg') }}">
        <title>{{ config('app.name', 'AmpuCoffe') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <nav class="navbar navbar-expand-lg navbar-dark sticky-top site-navbar">
            <div class="container nav-shell py-2">
                <a class="navbar-brand d-inline-flex align-items-center" href="{{ route('home') }}" aria-label="{{ __('ui.ampucoffe_home') }}">
                    <span class="brand-wordmark">Ampu<span>Coffe</span></span>
                </a>
                <button class="navbar-toggler menu-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="{{ __('ui.toggle_navigation') }}">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>

                <div class="collapse navbar-collapse" id="mainNavbar">
                    <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
                        <li class="nav-item"><a class="nav-link" href="{{ route('home') }}">{{ __('ui.home') }}</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('menu') }}">{{ __('ui.menu') }}</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#promos">{{ __('ui.promo') }}</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#contact">{{ __('ui.contact') }}</a></li>
                        @auth
                            @if(auth()->user()->role?->slug === 'admin')
                                <li class="nav-item"><a class="nav-link" href="{{ route('admin.dashboard') }}">{{ __('ui.dashboard') }}</a></li>
                                <li class="nav-item"><a class="nav-link" href="{{ route('admin.products') }}">{{ __('ui.inventory') }}</a></li>
                                <li class="nav-item"><a class="nav-link" href="{{ route('admin.orders') }}">{{ __('ui.orders') }}</a></li>
                                <li class="nav-item"><a class="nav-link" href="{{ route('admin.tables') }}">{{ __('ui.qr_tables') }}</a></li>
                                <li class="nav-item"><a class="nav-link" href="{{ route('admin.users') }}">{{ __('ui.users') }}</a></li>
                            @elseif(auth()->user()->role?->slug === 'cashier')
                                <li class="nav-item"><a class="nav-link" href="{{ route('cashier.pos') }}">{{ __('ui.cashier_pos') }}</a></li>
                                <li class="nav-item"><a class="nav-link" href="{{ route('cashier.qr-orders') }}">{{ __('ui.qr_orders_title') }}</a></li>
                                <li class="nav-item"><a class="nav-link" href="{{ route('cashier.orders') }}">{{ __('ui.all_orders') }}</a></li>
                            @else
                                <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}">{{ __('ui.my_orders') }}</a></li>
                                <li class="nav-item"><a class="nav-link" href="{{ route('cart.index') }}">{{ __('ui.cart') }}</a></li>
                            @endif
                            <li class="nav-item">
                                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-light btn-sm">{{ __('ui.logout') }}</button>
                                </form>
                            </li>
                        @else
                            <li class="nav-item">
                                <button type="button" class="btn btn-outline-light nav-auth-button" data-bs-toggle="modal" data-bs-target="#loginModal">{{ __('ui.login') }}</button>
                            </li>
                            <li class="nav-item">
                                <button type="button" class="btn btn-primary nav-auth-button" data-bs-toggle="modal" data-bs-target="#registerModal">{{ __('ui.register') }}</button>
                            </li>
                        @endauth
                        <li class="nav-item">
                            <div class="language-switch" role="group" aria-label="{{ __('ui.language') }}">
                                @foreach(['en' => 'EN', 'id' => 'ID'] as $locale => $label)
                                    <form method="POST" action="{{ route('language.switch', $locale) }}">
                                        @csrf
                                        <button type="submit" class="language-option {{ app()->getLocale() === $locale ? 'is-active' : '' }}" lang="{{ $locale }}" aria-pressed="{{ app()->getLocale() === $locale ? 'true' : 'false' }}">
                                            {{ $label }}
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        @guest
            @include('components.auth-modals')
        @endguest

        @if(session('success'))
            <div class="container mt-3">
                <div class="alert alert-success">{{ session('success') }}</div>
            </div>
        @endif

        @if(session('error'))
            <div class="container mt-3">
                <div class="alert alert-danger">{{ session('error') }}</div>
            </div>
        @endif

        <main>
            @yield('content')
        </main>

        <button type="button" class="back-to-top" data-back-to-top aria-label="{{ __('ui.back_to_top') }}" title="{{ __('ui.back_to_top') }}">
            <span aria-hidden="true">↑</span>
        </button>

        <footer class="footer mt-5">
            <div class="container">
                <div class="row gy-4 align-items-center">
                    <div class="col-md-6">
                        <h4 class="fw-bold text-white">AmpuCoffe</h4>
                        <p class="mb-0">{{ __('ui.footer_tagline') }}</p>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <p class="mb-1">{{ __('ui.footer_closing') }}</p>
                        <a href="{{ route('menu') }}">{{ __('ui.explore_menu') }}</a>
                    </div>
                </div>
            </div>
        </footer>
        @stack('scripts')
    </body>
</html>
