@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <span class="eyebrow">{{ __('ui.admin_control_center') }}</span>
                <h1 class="fw-bold mb-0">{{ __('ui.user_management') }}</h1>
                <p class="text-muted mb-0">{{ __('ui.manage_accounts_description') }}</p>
            </div>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-primary">{{ __('ui.back_to_dashboard') }}</a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card summary-card p-4 p-md-5 mb-4">
            <h2 class="h4 fw-bold">{{ __('ui.add_user') }}</h2>
            <form method="POST" action="{{ route('admin.users.store') }}" class="row g-3">
                @csrf
                <div class="col-md-6">
                    <label class="form-label" for="new-user-name">{{ __('ui.name') }}</label>
                    <input class="form-control" id="new-user-name" name="name" value="{{ old('name') }}" required maxlength="255">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="new-user-username">{{ __('ui.username') }}</label>
                    <input class="form-control" id="new-user-username" name="username" value="{{ old('username') }}" required maxlength="30">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="new-user-email">{{ __('ui.email') }}</label>
                    <input class="form-control" id="new-user-email" name="email" type="email" value="{{ old('email') }}" required maxlength="255">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="new-user-phone">{{ __('ui.phone') }}</label>
                    <input class="form-control" id="new-user-phone" name="phone" value="{{ old('phone') }}" maxlength="30">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="new-user-role">{{ __('ui.role') }}</label>
                    <select class="form-select" id="new-user-role" name="role_id" required>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}" @selected(old('role_id') == $role->id)>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="new-user-status">{{ __('ui.status') }}</label>
                    <select class="form-select" id="new-user-status" name="status" required>
                        @foreach(['active', 'inactive', 'blocked'] as $status)
                            <option value="{{ $status }}" @selected(old('status', 'active') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="new-user-password">{{ __('ui.password') }}</label>
                    <input class="form-control" id="new-user-password" name="password" type="password" required minlength="8">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="new-user-password-confirmation">{{ __('ui.password_confirmation') }}</label>
                    <input class="form-control" id="new-user-password-confirmation" name="password_confirmation" type="password" required minlength="8">
                </div>
                <div class="col-12">
                    <button class="btn btn-primary" type="submit">{{ __('ui.add_user') }}</button>
                </div>
            </form>
        </div>

        <div class="card summary-card p-4 p-md-5">
            <h2 class="h4 fw-bold mb-4">{{ __('ui.all_users') }}</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('ui.name') }}</th>
                            <th>{{ __('ui.username') }}</th>
                            <th>{{ __('ui.email') }}</th>
                            <th>{{ __('ui.role') }}</th>
                            <th>{{ __('ui.status') }}</th>
                            <th class="text-end">{{ __('ui.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr>
                                <td>{{ $user->name }}</td>
                                <td>{{ $user->username }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ $user->role?->name ?? '-' }}</td>
                                <td><span class="badge {{ $user->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($user->status) }}</span></td>
                                <td>
                                    <details>
                                        <summary class="btn btn-outline-primary btn-sm">{{ __('ui.edit_user') }}</summary>
                                        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="row g-2 mt-3 p-3 bg-light rounded">
                                            @csrf
                                            @method('PUT')
                                            <div class="col-md-6">
                                                <input class="form-control" name="name" value="{{ $user->name }}" required maxlength="255" aria-label="{{ __('ui.name') }}">
                                            </div>
                                            <div class="col-md-6">
                                                <input class="form-control" name="username" value="{{ $user->username }}" required maxlength="30" aria-label="{{ __('ui.username') }}">
                                            </div>
                                            <div class="col-md-6">
                                                <input class="form-control" name="email" type="email" value="{{ $user->email }}" required maxlength="255" aria-label="{{ __('ui.email') }}">
                                            </div>
                                            <div class="col-md-6">
                                                <input class="form-control" name="phone" value="{{ $user->phone }}" maxlength="30" aria-label="{{ __('ui.phone') }}">
                                            </div>
                                            <div class="col-md-4">
                                                <select class="form-select" name="role_id" required aria-label="{{ __('ui.role') }}">
                                                    @foreach($roles as $role)
                                                        <option value="{{ $role->id }}" @selected($user->role_id === $role->id)>{{ $role->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <select class="form-select" name="status" required aria-label="{{ __('ui.status') }}">
                                                    @foreach(['active', 'inactive', 'blocked'] as $status)
                                                        <option value="{{ $status }}" @selected($user->status === $status)>{{ ucfirst($status) }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <input class="form-control" name="password" type="password" minlength="8" placeholder="{{ __('ui.new_password_optional') }}" aria-label="{{ __('ui.password') }}">
                                            </div>
                                            <div class="col-12">
                                                <input class="form-control" name="password_confirmation" type="password" minlength="8" placeholder="{{ __('ui.confirm_new_password') }}" aria-label="{{ __('ui.password_confirmation') }}">
                                            </div>
                                            <div class="col-12">
                                                <button class="btn btn-primary btn-sm" type="submit">{{ __('ui.save_changes') }}</button>
                                            </div>
                                        </form>
                                    </details>
                                    @if($user->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.delete', $user) }}" class="d-inline" onsubmit="return confirm(@js(__('ui.confirm_delete_user')))">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-outline-danger btn-sm" type="submit">{{ __('ui.delete_user') }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">{{ __('ui.no_users') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
