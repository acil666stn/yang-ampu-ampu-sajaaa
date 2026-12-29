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
        <div class="auth-shell">
            <div class="auth-card">
                <a href="{{ route('home') }}" class="auth-logo mb-4">
                    Ampu<span class="text-coffee">Coffe</span>
                </a>
                {{ $slot }}
                <div class="text-center mt-4">
                    <a href="{{ route('home') }}" class="small text-coffee text-decoration-none">← {{ __('ui.back_to_storefront') }}</a>
                </div>
            </div>
        </div>
    </body>
</html>
