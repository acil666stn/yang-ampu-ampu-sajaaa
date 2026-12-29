<section>
    <header class="mb-4">
        <span class="eyebrow">{{ __('ui.stay_secure') }}</span>
        <h2 class="h4 fw-bold mt-2 mb-1">{{ __('ui.update_password') }}</h2>
        <p class="text-muted mb-0">{{ __('ui.strong_password') }}</p>
    </header>

    <form method="post" action="{{ route('password.update') }}">
        @csrf
        @method('put')

        <div class="mb-3">
            <label for="update_password_current_password" class="form-label">{{ __('ui.current_password') }}</label>
            <input id="update_password_current_password" name="current_password" type="password" class="form-control" autocomplete="current-password">
            @foreach($errors->updatePassword->get('current_password') as $message)<div class="form-error">{{ $message }}</div>@endforeach
        </div>

        <div class="mb-3">
            <label for="update_password_password" class="form-label">{{ __('ui.new_password') }}</label>
            <input id="update_password_password" name="password" type="password" class="form-control" autocomplete="new-password">
            @foreach($errors->updatePassword->get('password') as $message)<div class="form-error">{{ $message }}</div>@endforeach
        </div>

        <div class="mb-3">
            <label for="update_password_password_confirmation" class="form-label">{{ __('ui.confirm_password') }}</label>
            <input id="update_password_password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password">
            @foreach($errors->updatePassword->get('password_confirmation') as $message)<div class="form-error">{{ $message }}</div>@endforeach
        </div>

        <button type="submit" class="btn btn-primary px-4">{{ __('ui.save_password') }}</button>
    </form>
</section>
