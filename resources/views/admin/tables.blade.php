@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <span class="eyebrow">{{ __('ui.admin_control_center') }}</span>
                <h1 class="fw-bold mb-0">{{ __('ui.qr_manage_tables') }}</h1>
                <p class="text-muted mb-0">{{ __('ui.qr_manage_tables_desc') }}</p>
            </div>
        </div>

        @if($localUrlWarning)
            <div class="qr-local-warning mb-4" role="alert">{{ __('ui.qr_local_url_warning') }}</div>
        @endif

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card summary-card p-4">
                    <h2 class="h5 fw-bold mb-3">{{ __('ui.qr_add_table') }}</h2>
                    <form method="POST" action="{{ route('admin.tables.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="qr-table-number">{{ __('ui.qr_table_number') }}</label>
                            <input class="form-control" id="qr-table-number" name="table_number" value="{{ old('table_number') }}" placeholder="Meja 1" maxlength="50" required>
                        </div>
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" value="1" id="qr-table-active" name="is_active" checked>
                            <label class="form-check-label" for="qr-table-active">{{ __('ui.qr_active') }}</label>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">{{ __('ui.qr_add_table') }}</button>
                    </form>
                    <div class="mt-4 pt-3 border-top small text-muted">
                        <strong>{{ __('ui.qr_app_url_label') }}:</strong>
                        <span class="d-block mt-1">{{ $appUrl }}</span>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                @if($tables->isEmpty())
                    <div class="empty-state">
                        <div class="empty-state-icon">☕</div>
                        <p class="mb-0">{{ __('ui.qr_manage_tables_desc') }}</p>
                    </div>
                @else
                    <div class="d-grid gap-3">
                        @foreach($tables as $table)
                            <article class="qr-table-card {{ $table->is_active ? '' : 'is-inactive' }}">
                                <div class="qr-table-qr">
                                    <img src="{{ route('admin.tables.qr', $table) }}" alt="{{ __('ui.qr_table_badge', ['number' => $table->table_number]) }}">
                                    <a href="{{ route('admin.tables.qr.download', $table) }}" class="btn btn-sm btn-outline-primary w-100">{{ __('ui.qr_download_qr') }}</a>
                                    <button type="button" class="btn btn-sm btn-outline-secondary w-100 no-print" onclick="window.printQrCard(this)">{{ __('ui.qr_print_qr') }}</button>
                                </div>
                                <div class="min-w-0">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <h2 class="qr-table-number mb-0">{{ $table->table_number }}</h2>
                                        <span class="status-pill">{{ $table->is_active ? __('ui.qr_active') : __('ui.qr_inactive_status') }}</span>
                                    </div>
                                    <a href="{{ $table->url() }}" target="_blank" rel="noopener" class="qr-table-url">{{ $table->url() }}</a>

                                    <div class="d-flex flex-wrap gap-2 mb-3 no-print">
                                        <a href="{{ route('qr.table', $table->token) }}" target="_blank" rel="noopener" class="btn btn-sm btn-primary">{{ __('ui.qr_open_menu') }}</a>
                                        <form method="POST" action="{{ route('admin.tables.token', $table) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-primary">{{ __('ui.qr_regenerate_token') }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.tables.delete', $table) }}" class="d-inline" onsubmit="return confirm('{{ __('ui.qr_delete_table_confirm') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('ui.qr_delete_table') }}</button>
                                        </form>
                                    </div>

                                    <form method="POST" action="{{ route('admin.tables.update', $table) }}" class="row g-2 align-items-end no-print">
                                        @csrf
                                        @method('PUT')
                                        <div class="col-sm-6">
                                            <label class="form-label small" for="edit-table-{{ $table->id }}">{{ __('ui.qr_table_number') }}</label>
                                            <input class="form-control form-control-sm" id="edit-table-{{ $table->id }}" name="table_number" value="{{ $table->table_number }}" maxlength="50" required>
                                        </div>
                                        <div class="col-sm-3">
                                            <label class="form-label small" for="edit-active-{{ $table->id }}">{{ __('ui.status') }}</label>
                                            <select class="form-select form-select-sm" id="edit-active-{{ $table->id }}" name="is_active">
                                                <option value="1" @selected($table->is_active)>{{ __('ui.qr_active') }}</option>
                                                <option value="0" @selected(! $table->is_active)>{{ __('ui.qr_inactive_status') }}</option>
                                            </select>
                                        </div>
                                        <div class="col-sm-3">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary w-100">{{ __('ui.save_changes') }}</button>
                                        </div>
                                    </form>
                                </div>

                                <div class="qr-print-sheet d-none">
                                    <div class="text-center">
                                        <div class="receipt-brand">AmpuCoffe</div>
                                        <h2>{{ __('ui.qr_table_badge', ['number' => $table->table_number]) }}</h2>
                                        <img src="{{ route('admin.tables.qr', $table) }}" alt="QR {{ $table->table_number }}" style="width: 220px; height: 220px;">
                                        <p class="small text-muted">{{ __('ui.qr_menu_subtitle') }}</p>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    window.printQrCard = (button) => {
        const card = button.closest('.qr-table-card');
        const sheet = card?.querySelector('.qr-print-sheet');
        if (!sheet) return;
        document.querySelectorAll('.qr-print-sheet').forEach((item) => item.classList.remove('is-printing'));
        sheet.classList.add('is-printing');
        window.print();
        window.setTimeout(() => sheet.classList.remove('is-printing'), 500);
    };
</script>
@endpush
