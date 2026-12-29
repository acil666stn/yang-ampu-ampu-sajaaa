<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#2c1d17">
    <title>{{ __('ui.qr_invalid_title') }} · AmpuCoffe</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/LogoAmpu.jpeg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="qr-page qr-subpage">
    <main class="qr-invalid-shell">
        <img src="{{ asset('images/LogoAmpu.jpeg') }}" alt="AmpuCoffe" class="qr-invalid-logo">
        <div class="qr-brand-name">Ampu<span>Coffe</span></div>
        <div class="qr-invalid-icon" aria-hidden="true">☕</div>
        <h1>{{ __('ui.qr_invalid_title') }}</h1>
        <p>{{ $reason }}</p>
    </main>
</body>
</html>
