<section>
    <header class="mb-3">
        <span class="eyebrow text-danger">{{ __('ui.take_care') }}</span>
        <h2 class="h5 fw-bold mt-2 mb-1">{{ __('ui.delete_account') }}</h2>
        <p class="text-muted small mb-0">{{ __('ui.delete_account_notice') }}</p>
    </header>

    <form method="post" action="{{ route('profile.destroy') }}" onsubmit="return confirm(@js(__('ui.delete_account_confirm')));">
        @csrf
        @method('delete')
        <label for="delete-account-password" class="form-label">{{ __('ui.current_password') }}</label>
        <input id="delete-account-password" name="password" type="password" class="form-control mb-2" autocomplete="current-password" required>
        @foreach($errors->userDeletion->get('password') as $message)<div class="form-error mb-2">{{ $message }}</div>@endforeach
        <button type="submit" class="btn btn-outline-danger">{{ __('ui.delete_my_account') }}</button>
    </form>
</section>
