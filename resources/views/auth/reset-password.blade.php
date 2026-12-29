<x-guest-layout>
    <div class="mb-4">
        <span class="eyebrow">{{ __('ui.one_last_step') }}</span>
        <h1 class="h2 fw-bold mt-2 mb-1">{{ __('ui.choose_new_password') }}</h1>
        <p class="text-muted mb-0">{{ __('ui.strong_memorable_password') }}</p>
    </div>
    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div class="mb-3">
            <label for="email" class="form-label">{{ __('ui.email_address') }}</label>
            <input id="email" class="form-control" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username">
            @error('email')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">{{ __('ui.new_password') }}</label>
            <input id="password" class="form-control" type="password" name="password" required autocomplete="new-password">
            @error('password')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div class="mb-4">
            <label for="password_confirmation" class="form-label">{{ __('ui.confirm_new_password') }}</label>
            <input id="password_confirmation" class="form-control" type="password" name="password_confirmation" required autocomplete="new-password">
            @error('password_confirmation')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('ui.reset_password') }}</button>
    </form>
</x-guest-layout>
