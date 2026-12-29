@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div>
                <span class="eyebrow">{{ __('ui.keep_things_moving') }}</span>
                <h1 class="fw-bold mb-0">{{ __('ui.all_orders') }}</h1>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                @if(auth()->user()->role?->slug === 'cashier')
                    <a href="{{ route('cashier.pos') }}" class="btn btn-outline-primary">{{ __('ui.back_to_dashboard') }}</a>
                @else
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-primary">{{ __('ui.back_to_dashboard') }}</a>
                @endif
            </div>
        </div>

        <div class="card summary-card p-4 p-md-5 mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                <div>
                    <span class="eyebrow">{{ __('ui.sales_overview') }}</span>
                    <h2 class="h4 fw-bold mb-0">{{ __('ui.daily_monthly_results') }}</h2>
                </div>
            </div>

            @if(auth()->user()->role?->slug !== 'cashier')
            <form method="GET" action="{{ route('admin.orders.export') }}" class="row g-3 mb-4 align-items-end">
                <div class="col-md-4">
                    <label for="export-month" class="form-label small fw-semibold">{{ __('ui.export_month') }}</label>
                    <select id="export-month" name="month" class="form-select" required>
                        @foreach(range(1, 12) as $monthNumber)
                            @php($monthValue = (string) $monthNumber)
                            <option value="{{ $monthValue }}" data-month-name="{{ \Carbon\Carbon::createFromDate(2020, $monthNumber, 1)->locale('en')->translatedFormat('F') }}" @selected($exportMonth === $monthValue)>
                                {{ \Carbon\Carbon::createFromDate(2020, $monthNumber, 1)->translatedFormat('F') }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="export-year" class="form-label small fw-semibold">{{ __('ui.export_year') }}</label>
                    <select id="export-year" name="year" class="form-select" required>
                        @foreach($availableYears as $yearOption)
                            <option value="{{ $yearOption['value'] }}" @selected($exportYear === $yearOption['value'])>{{ $yearOption['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="export-filename" class="form-label small fw-semibold">{{ __('ui.export_filename') }}</label>
                    <input id="export-filename" class="form-control" type="text" value="{{ \Carbon\Carbon::createFromDate((int) $exportYear, (int) $exportMonth, 1)->locale('en')->translatedFormat('F') }}-Sales-Report-{{ $exportYear }}.csv" data-export-filename readonly>
                    <div class="form-text">{{ __('ui.export_filename_auto') }}</div>
                </div>
                <div class="col-md-12">
                    <button type="submit" class="btn btn-success w-100">{{ __('ui.save_export') }}</button>
                </div>
            </form>
            @endif

            <form method="GET" action="{{ auth()->user()->role?->slug === 'cashier' ? route('cashier.orders') : route('admin.orders') }}" class="row g-3 mb-4 align-items-end">
                <input type="hidden" name="period" value="{{ $period }}">
                @if($period === 'daily')
                    <div class="col-md-4">
                        <label for="date" class="form-label small fw-semibold">{{ __('ui.date') }}</label>
                        <select id="date" name="date" class="form-select">
                            <option value="all" {{ ! $selectedDate || $selectedDate === 'all' ? 'selected' : '' }}>{{ __('ui.all_dates') }}</option>
                            @foreach($availableDates as $dateOption)
                                <option value="{{ $dateOption['value'] }}" {{ $selectedDate === $dateOption['value'] ? 'selected' : '' }}>{{ $dateOption['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-md-{{ $period === 'daily' ? 4 : 6 }}">
                    <label for="month" class="form-label small fw-semibold">{{ __('ui.month') }}</label>
                    <select id="month" name="month" class="form-select">
                        <option value="all" {{ ! $selectedMonth || $selectedMonth === 'all' ? 'selected' : '' }}>{{ __('ui.all_months') }}</option>
                        @foreach($availableMonths as $monthOption)
                            <option value="{{ $monthOption['value'] }}" {{ $selectedMonth === $monthOption['value'] ? 'selected' : '' }}>{{ $monthOption['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-{{ $period === 'daily' ? 4 : 6 }}">
                    <label for="year" class="form-label small fw-semibold">{{ __('ui.year') }}</label>
                    <select id="year" name="year" class="form-select">
                        <option value="all" {{ ! $selectedYear || $selectedYear === 'all' ? 'selected' : '' }}>{{ __('ui.all_years') }}</option>
                        @foreach($availableYears as $yearOption)
                            <option value="{{ $yearOption['value'] }}" {{ $selectedYear === $yearOption['value'] ? 'selected' : '' }}>{{ $yearOption['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary">{{ __('ui.apply_filter') }}</button>
                </div>
            </form>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="dashboard-stat h-100">
                        <div class="eyebrow">{{ __('ui.revenue') }}</div>
                        <div class="display-6 fw-bold">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="dashboard-stat h-100">
                        <div class="eyebrow">{{ __('ui.orders') }}</div>
                        <div class="display-6 fw-bold">{{ $totalOrders }}</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="dashboard-stat h-100">
                        <div class="eyebrow">{{ __('ui.period') }}</div>
                        <div class="display-6 fw-bold text-capitalize">{{ $period }}</div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ $period === 'daily' ? __('ui.date') : __('ui.month') }}</th>
                            <th>{{ __('ui.orders') }}</th>
                            <th>{{ __('ui.sales') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reportData as $row)
                            <tr>
                                <td>
                                    @if($period === 'daily')
                                        {{ \Carbon\Carbon::parse($row['label'])->translatedFormat('d M Y') }}
                                    @else
                                        {{ \Carbon\Carbon::createFromFormat('Y-m', $row['label'])->translatedFormat('M Y') }}
                                    @endif
                                </td>
                                <td>{{ $row['order_count'] }}</td>
                                <td>Rp {{ number_format((float) $row['total_sales'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">{{ __('ui.no_sales_period') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card summary-card p-4 p-md-5">
            @php($sections = [
                ['title' => __('ui.online_orders'), 'orders' => $onlineOrders, 'empty' => __('ui.no_online_orders')],
                ['title' => __('ui.in_store_orders'), 'orders' => $inStoreOrders, 'empty' => __('ui.no_in_store_orders')],
            ])

            @foreach($sections as $section)
                @php($sectionOrders = $section['orders'])
                <div class="mb-4">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                        <h3 class="h5 fw-bold mb-0">{{ $section['title'] }}</h3>
                        <span class="badge bg-light text-dark">{{ __('ui.order_count', ['count' => $sectionOrders->count()]) }}</span>
                    </div>

                    @forelse($sectionOrders as $order)
                            <div class="order-row border border-light-subtle rounded-4 p-3 p-md-4 mb-3 shadow-sm">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                                    <div>
                                        <div class="fw-semibold">{{ $order->order_number }}</div>
                                        <small class="text-muted">{{ $order->getAttribute('customer_name') ?: ($order->customer->name ?? __('ui.guest')) }} • {{ $order->created_at?->copy()->timezone(config('app.business_timezone'))->format('d M Y') }}</small>
                                    </div>
                                    <span class="status-pill">{{ __('ui.status_'.$order->status) }}</span>
                                </div>
                                <div class="mt-2">
                                    @foreach($order->items as $item)
                                        <div>{{ $item->product->name }} x {{ $item->quantity }}</div>
                                    @endforeach
                                </div>
                                @if($order->notes)
                                    <div class="mt-2 small text-muted"><strong>{{ __('ui.customer_details') }}:</strong> {{ Str::limit($order->notes, 120) }}</div>
                                @endif
                                <div class="mt-2 fw-bold">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
                                @if(in_array($order->getAttribute('order_type'), ['pos', 'qr_table', 'dine_in', 'take_away'], true))
                                    <a href="{{ auth()->user()->role?->slug === 'cashier' ? route('cashier.receipt', $order) : route('admin.qr-orders.receipt', $order) }}" class="btn btn-outline-primary btn-lg mt-3 px-4" target="_blank">{{ __('ui.view_receipt') }}</a>
                                @else
                                    <a href="{{ auth()->user()->role?->slug === 'cashier' ? route('cashier.orders.show', $order) : route('admin.orders.show', $order) }}" class="btn btn-outline-primary btn-lg mt-3 px-4">{{ __('ui.view_details') }}</a>
                                    @if($order->whatsappConfirmationUrl())
                                        <a href="{{ $order->whatsappConfirmationUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-success btn-lg mt-3 px-4">{{ __('ui.confirm_order_whatsapp') }}</a>
                                    @endif
                                @endif
                                @include('components.admin-payment-review', ['order' => $order])
                            </div>
                            @if(!$loop->last)
                                <hr class="my-3 border-2 border-light-subtle opacity-100">
                            @endif
                    @empty
                        <p class="text-muted mb-0">{{ $section['empty'] }}</p>
                    @endforelse
                </div>
            @endforeach

            <div class="mt-4 d-flex justify-content-center">
                {{ $orders->links() }}
            </div>
        </div>
    </div>
@endsection
