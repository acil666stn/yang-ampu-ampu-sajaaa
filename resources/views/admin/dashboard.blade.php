@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div>
                <span class="eyebrow">{{ __('ui.admin_control_center') }}</span>
                <h1 class="fw-bold mb-0">{{ __('ui.welcome_back', ['name' => auth()->user()->name]) }}</h1>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('admin.products') }}" class="btn btn-primary">{{ __('ui.manage_inventory') }}</a>
                <a href="{{ route('admin.orders') }}" class="btn btn-outline-primary">{{ __('ui.view_all_orders') }}</a>
                <a href="{{ route('admin.users') }}" class="btn btn-outline-primary">{{ __('ui.manage_users') }}</a>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="dashboard-stat">
                    <div class="eyebrow">{{ __('ui.sales') }}</div>
                    <div class="text-muted small mt-2">{{ __('ui.total_sales') }}</div>
                    <div class="display-6 fw-bold">Rp {{ number_format($totalSales, 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dashboard-stat">
                    <div class="eyebrow">{{ __('ui.needs_attention') }}</div>
                    <div class="text-muted small mt-2">{{ __('ui.pending_orders') }}</div>
                    <div class="display-6 fw-bold">{{ $pendingOrders }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dashboard-stat">
                    <div class="eyebrow">{{ __('ui.on_the_menu') }}</div>
                    <div class="text-muted small mt-2">{{ __('ui.products') }}</div>
                    <div class="display-6 fw-bold">{{ $productCount }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dashboard-stat">
                    <div class="eyebrow">{{ __('ui.restock_soon') }}</div>
                    <div class="text-muted small mt-2">{{ __('ui.low_stock') }}</div>
                    <div class="display-6 fw-bold">{{ $lowStockProducts->count() }}</div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            @foreach([['title' => __('ui.daily_sales_7_days'), 'bars' => $dailySales], ['title' => __('ui.monthly_sales_6_months'), 'bars' => $monthlySales]] as $chart)
                @php($maxSales = max((float) $chart['bars']->max('total'), 1))
                <div class="col-lg-6">
                    <div class="card summary-card p-4 h-100">
                        <span class="eyebrow">{{ __('ui.paid_orders') }}</span>
                        <h2 class="h5 fw-bold mt-2 mb-4">{{ $chart['title'] }}</h2>
                        <div class="sales-chart" role="img" aria-label="{{ $chart['title'] }}">
                            @foreach($chart['bars'] as $bar)
                                <div class="sales-chart-column" title="{{ $bar['label'] }}: Rp {{ number_format($bar['total'], 0, ',', '.') }}">
                                    <span class="sales-chart-value">{{ $bar['total'] > 0 ? number_format($bar['total'] / 1000, 0).'k' : '' }}</span>
                                    <div class="sales-chart-track">
                                        <div class="sales-chart-bar" style="height: {{ $bar['total'] > 0 ? max(8, ($bar['total'] / $maxSales) * 100) : 0 }}%"></div>
                                    </div>
                                    <span class="sales-chart-label">{{ $bar['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card summary-card p-4 p-md-5">
                    <span class="eyebrow">{{ __('ui.order_queue') }}</span>
                    <h3 class="fw-bold mt-2 mb-3">{{ __('ui.recent_orders') }}</h3>
                    @if($orders->count())
                        @foreach($orders as $order)
                            <div class="order-row">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                                    <div>
                                        <div class="fw-semibold">{{ $order->order_number }}</div>
                                        <small class="text-muted">{{ $order->getAttribute('customer_name') ?: ($order->customer->name ?? __('ui.guest')) }}</small>
                                    </div>
                                    <span class="status-pill">{{ __('ui.status_'.$order->status) }}</span>
                                </div>
                                <div class="mt-2 fw-bold">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
                                @include('components.admin-payment-review', ['order' => $order])
                            </div>
                        @endforeach
                    @else
                        <div class="empty-state py-4">
                            <div class="empty-state-icon">☕</div>
                            <h3 class="h6 fw-bold">{{ __('ui.all_caught_up') }}</h3>
                            <p class="text-muted mb-0">{{ __('ui.new_orders_here') }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card summary-card p-4">
                    <span class="eyebrow">{{ __('ui.inventory') }}</span>
                    <h3 class="fw-bold mt-2 mb-3">{{ __('ui.low_stock_watch') }}</h3>
                    @if($lowStockProducts->count())
                        @foreach($lowStockProducts as $product)
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span>{{ $product->name }}</span>
                                <span class="badge bg-warning text-dark">{{ $product->stock_quantity }}</span>
                            </div>
                        @endforeach
                    @else
                        <div class="alert alert-success mb-0">{{ __('ui.stock_sufficient') }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
