<section>
    <header class="mb-4">
        <span class="eyebrow">{{ __('ui.your_details') }}</span>
        <h2 class="h4 fw-bold mt-2 mb-1">{{ __('ui.profile_information') }}</h2>
        <p class="text-muted mb-0">{{ __('ui.complete_customer_profile') }}</p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}">
        @csrf
        @method('patch')

        <div class="mb-3">
            <label for="name" class="form-label">{{ __('ui.name') }}</label>
            <input id="name" name="name" type="text" class="form-control" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name">
            @error('name')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">{{ __('ui.email_address') }}</label>
            <input id="email" name="email" type="email" class="form-control" value="{{ old('email', $user->email) }}" required autocomplete="username">
            @error('email')<div class="form-error">{{ $message }}</div>@enderror

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-3">
                    <p class="small text-muted">
                        {{ __('ui.email_unverified') }}

                        <button form="send-verification" class="btn btn-link btn-sm p-0 text-coffee">
                            {{ __('ui.resend_verification') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="small text-success">
                            {{ __('ui.verification_link_sent') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="mb-3">
            <label for="phone" class="form-label">{{ __('ui.whatsapp_number') }}</label>
            <input id="phone" name="phone" type="tel" class="form-control" value="{{ old('phone', $user->phone) }}" maxlength="25" autocomplete="tel" placeholder="08xxxxxxxxxx" required>
            @error('phone')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="address" class="form-label">{{ __('ui.profile_address') }}</label>
            <textarea id="address" name="address" class="form-control" rows="3" maxlength="2000" autocomplete="street-address" placeholder="{{ __('ui.profile_address_placeholder') }}" required>{{ old('address', $user->customerProfile?->address) }}</textarea>
            <div class="form-text">{{ __('ui.profile_address_help') }}</div>
            @error('address')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <button type="submit" class="btn btn-primary px-4">{{ __('ui.save_changes') }}</button>
    </form>
</section>
