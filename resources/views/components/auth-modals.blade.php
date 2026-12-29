<div class="modal fade auth-modal" id="loginModal" tabindex="-1" aria-labelledby="loginModalTitle" aria-hidden="true" @if(old('auth_type') === 'login') data-open-on-load="true" @endif>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content auth-modal-content">
            <button type="button" class="auth-modal-close" data-bs-dismiss="modal" aria-label="{{ __('ui.close_login') }}">
                <span aria-hidden="true">&times;</span>
            </button>
            <div class="auth-modal-glow" aria-hidden="true"></div>
            <div class="modal-body">
                <a href="{{ route('home') }}" class="auth-logo mb-4">
                    Ampu<span class="text-coffee">Coffe</span>
                </a>
                <span class="eyebrow">{{ __('ui.good_to_have_you_back') }}</span>
                <h2 class="h2 fw-bold mt-2 mb-1" id="loginModalTitle">{{ __('ui.welcome_back_simple') }}</h2>
                <p class="text-muted mb-4">{{ __('ui.sign_in_next_cup') }}</p>

                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <input type="hidden" name="auth_type" value="login">
                    <div class="mb-3">
                        <label for="modal-login-identifier" class="form-label">{{ __('ui.username_or_email') }}</label>
                        <input id="modal-login-identifier" class="form-control" type="text" name="login" value="{{ old('login', old('email')) }}" required autocomplete="username" placeholder="{{ __('ui.username_or_email_placeholder') }}">
                        @error('login')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <label for="modal-login-password" class="form-label">{{ __('ui.password') }}</label>
                            <a class="small text-coffee text-decoration-none mb-2" href="{{ route('password.request') }}">{{ __('ui.forgot_password') }}</a>
                        </div>
                        <input id="modal-login-password" class="form-control" type="password" name="password" required autocomplete="current-password" placeholder="{{ __('ui.your_password') }}">
                        @error('password')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-check mb-4">
                        <input id="modal-login-remember" type="checkbox" class="form-check-input" name="remember">
                        <label for="modal-login-remember" class="form-check-label text-muted">{{ __('ui.remember_me') }}</label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('ui.sign_in') }} <span aria-hidden="true">→</span></button>
                </form>

                <p class="text-center text-muted mt-4 mb-0">{{ __('ui.new_here') }}
                    <button type="button" class="auth-text-button" data-auth-switch="registerModal">{{ __('ui.create_account') }}</button>
                </p>
            </div>
        </div>
    </div>
</div>

<div class="modal fade auth-modal" id="registerModal" tabindex="-1" aria-labelledby="registerModalTitle" aria-hidden="true" @if(old('auth_type') === 'register') data-open-on-load="true" @endif>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content auth-modal-content auth-modal-content-register">
            <button type="button" class="auth-modal-close" data-bs-dismiss="modal" aria-label="{{ __('ui.close_registration') }}">
                <span aria-hidden="true">&times;</span>
            </button>
            <div class="auth-modal-glow" aria-hidden="true"></div>
            <div class="modal-body">
                <a href="{{ route('home') }}" class="auth-logo mb-3">
                    Ampu<span class="text-coffee">Coffe</span>
                </a>
                <span class="eyebrow">{{ __('ui.seat_at_table') }}</span>
                <h2 class="h2 fw-bold mt-2 mb-1" id="registerModalTitle">{{ __('ui.make_it_yours') }}</h2>
                <p class="text-muted mb-4">{{ __('ui.keep_favorites_close') }}</p>

                <form method="POST" action="{{ route('register') }}">
                    @csrf
                    <input type="hidden" name="auth_type" value="register">
                    <div class="mb-3">
                        <label for="modal-register-name" class="form-label">{{ __('ui.your_name') }}</label>
                        <input id="modal-register-name" class="form-control" type="text" name="name" value="{{ old('name') }}" required autocomplete="name" placeholder="{{ __('ui.name_placeholder') }}">
                        @error('name')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="modal-register-username" class="form-label">{{ __('ui.username') }}</label>
                        <input id="modal-register-username" class="form-control" type="text" name="username" value="{{ old('username') }}" required autocomplete="username" placeholder="{{ __('ui.choose_username') }}">
                        @error('username')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="modal-register-email" class="form-label">{{ __('ui.email_address') }}</label>
                        <input id="modal-register-email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" placeholder="you@example.com">
                        @error('email')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="modal-register-password" class="form-label">{{ __('ui.password') }}</label>
                            <input id="modal-register-password" class="form-control" type="password" name="password" required autocomplete="new-password" placeholder="{{ __('ui.choose_password') }}">
                            @error('password')<div class="form-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="modal-register-confirmation" class="form-label">{{ __('ui.confirm_password') }}</label>
                            <input id="modal-register-confirmation" class="form-control" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="{{ __('ui.type_again') }}">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg w-100 mt-4">{{ __('ui.create_my_account') }} <span aria-hidden="true">→</span></button>
                </form>

                <p class="text-center text-muted mt-4 mb-0">{{ __('ui.already_with_us') }}
                    <button type="button" class="auth-text-button" data-auth-switch="loginModal">{{ __('ui.sign_in') }}</button>
                </p>
            </div>
        </div>
    </div>
</div>
