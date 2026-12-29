<x-guest-layout>
    <div class="mb-4">
        <span class="eyebrow">{{ __('ui.fresh_start') }}</span>
        <h1 class="h2 fw-bold mt-2 mb-1">{{ __('ui.forgot_password') }}</h1>
        <p class="text-muted mb-0">{{ __('ui.reset_password_instructions') }}</p>
    </div>
    @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="mb-4">
            <label for="email" class="form-label">{{ __('ui.email_address') }}</label>
            <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="you@example.com">
            @error('email')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('ui.send_reset_link') }}</button>
    </form>
</x-guest-layout>
