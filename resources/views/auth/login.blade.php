<x-guest-layout>
    <div class="mb-4">
        <span class="eyebrow">{{ __('ui.good_to_have_you_back') }}</span>
        <h1 class="h2 fw-bold mt-2 mb-1">{{ __('ui.welcome_back_simple') }}</h1>
        <p class="text-muted mb-0">{{ __('ui.sign_in_next_cup') }}</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <input type="hidden" name="auth_type" value="login">

        <div class="mb-3">
            <label for="login" class="form-label">{{ __('ui.username_or_email') }}</label>
            <input id="login" class="form-control" type="text" name="login" value="{{ old('login', old('email')) }}" required autofocus autocomplete="username" placeholder="{{ __('ui.username_or_email_placeholder') }}">
            @error('login')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <label for="password" class="form-label">{{ __('ui.password') }}</label>
                @if (Route::has('password.request'))
                    <a class="small text-coffee text-decoration-none mb-2" href="{{ route('password.request') }}">{{ __('ui.forgot_password') }}</a>
                @endif
            </div>
            <input id="password" class="form-control" type="password" name="password" required autocomplete="current-password" placeholder="{{ __('ui.your_password') }}">
            @error('password')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-check mb-4">
            <label for="remember_me" class="form-check-label text-muted">
                <input id="remember_me" type="checkbox" class="form-check-input" name="remember">
                {{ __('ui.remember_me') }}
            </label>
        </div>

        <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('ui.sign_in') }} <span aria-hidden="true">→</span></button>
    </form>

    <p class="text-center text-muted mt-4 mb-0">{{ __('ui.new_here') }} <a href="{{ route('register') }}" class="fw-bold text-coffee text-decoration-none">{{ __('ui.create_account') }}</a></p>
</x-guest-layout>
