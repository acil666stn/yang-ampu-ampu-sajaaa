<x-guest-layout>
    <div class="text-center mb-4">
        <div class="empty-state-icon">✉</div>
        <span class="eyebrow">{{ __('ui.almost_there') }}</span>
        <h1 class="h2 fw-bold mt-2 mb-2">{{ __('ui.check_inbox') }}</h1>
        <p class="text-muted mb-0">{{ __('ui.verify_email_instructions') }}</p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="alert alert-success">
            {{ __('ui.registration_verification_sent') }}
        </div>
    @endif

    <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary">{{ __('ui.resend_verification_email') }}</button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-primary">
                {{ __('ui.logout') }}
            </button>
        </form>
    </div>
</x-guest-layout>
