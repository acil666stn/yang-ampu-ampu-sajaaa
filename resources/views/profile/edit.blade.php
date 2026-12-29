@extends('layouts.app')

@section('content')
    <section class="page-banner">
        <div class="container">
            <span class="eyebrow">{{ __('ui.your_account') }}</span>
            <h1 class="display-6 fw-bold mb-1">{{ __('ui.account_heading') }}</h1>
            <p class="text-white-50 mb-0">{{ __('ui.account_description') }}</p>
        </div>
    </section>

    <div class="container py-5">
        @if (session('status') === 'profile-updated' || session('status') === 'password-updated')
            <div class="alert alert-success">{{ __('ui.changes_saved') }}</div>
        @endif
        <div class="row g-4 mb-5">
            <div class="col-lg-7">
                <section class="profile-card p-4 p-md-5 mb-4">
                    @include('profile.partials.update-profile-information-form')
                </section>
            </div>
            <div class="col-lg-5">
                <section class="profile-card p-4 p-md-5 mb-4">
                    @include('profile.partials.update-password-form')
                </section>
                <section class="profile-card p-4 p-md-5 border border-danger border-opacity-25">
                    @include('profile.partials.delete-user-form')
                </section>
            </div>
        </div>
    </div>
@endsection
