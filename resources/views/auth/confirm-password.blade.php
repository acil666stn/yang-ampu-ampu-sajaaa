<x-guest-layout>
    <div class="mb-4">
        <span class="eyebrow">{{ __('ui.quick_security_check') }}</span>
        <h1 class="h2 fw-bold mt-2 mb-1">{{ __('ui.confirm_identity') }}</h1>
        <p class="text-muted mb-0">{{ __('ui.confirm_password_to_continue') }}</p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div class="mb-4">
            <label for="password" class="form-label">{{ __('ui.password') }}</label>
            <input id="password" class="form-control" type="password" name="password" required autocomplete="current-password">
            @error('password')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('ui.confirm_password') }}</button>
    </form>
</x-guest-layout>
