<x-guest-layout>
    <div class="mb-4">
        <span class="eyebrow">{{ __('ui.seat_at_table') }}</span>
        <h1 class="h2 fw-bold mt-2 mb-1">{{ __('ui.make_it_yours') }}</h1>
        <p class="text-muted mb-0">{{ __('ui.create_account_order_favorites') }}</p>
    </div>

    <form method="POST" action="{{ route('register') }}">
        @csrf
        <input type="hidden" name="auth_type" value="register">

        <div class="mb-3">
            <label for="name" class="form-label">{{ __('ui.your_name') }}</label>
            <input id="name" class="form-control" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="{{ __('ui.name_placeholder') }}">
            @error('name')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="username" class="form-label">{{ __('ui.username') }}</label>
            <input id="username" class="form-control" type="text" name="username" value="{{ old('username') }}" required autocomplete="username" placeholder="{{ __('ui.choose_username') }}">
            @error('username')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">{{ __('ui.email_address') }}</label>
            <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" placeholder="you@example.com">
            @error('email')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">{{ __('ui.password') }}</label>
            <input id="password" class="form-control" type="password" name="password" required autocomplete="new-password" placeholder="{{ __('ui.choose_password') }}">
            @error('password')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label">{{ __('ui.confirm_password') }}</label>
            <input id="password_confirmation" class="form-control" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="{{ __('ui.type_again') }}">
            @error('password_confirmation')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('ui.create_my_account') }} <span aria-hidden="true">→</span></button>
    </form>

    <p class="text-center text-muted mt-4 mb-0">{{ __('ui.already_with_us') }} <a href="{{ route('login') }}" class="fw-bold text-coffee text-decoration-none">{{ __('ui.sign_in') }}</a></p>
</x-guest-layout>
