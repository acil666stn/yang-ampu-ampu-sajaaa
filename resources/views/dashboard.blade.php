@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div>
                <span class="eyebrow">{{ __('ui.your_ampucoffe') }}</span>
                <h1 class="fw-bold mb-0">{{ __('ui.welcome_customer', ['name' => auth()->user()->name]) }}</h1>
            </div>
            <a href="{{ route('menu') }}" class="btn btn-primary">{{ __('ui.find_favorite') }} <span aria-hidden="true">→</span></a>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="dashboard-stat h-100">
                    <div class="eyebrow">{{ __('ui.so_far') }}</div>
                    <div class="text-muted small mt-2">{{ __('ui.total_orders') }}</div>
                    <div class="display-6 fw-bold">{{ $orders->count() }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="dashboard-stat h-100">
                    <div class="eyebrow">{{ __('ui.in_the_works') }}</div>
                    <div class="text-muted small mt-2">{{ __('ui.latest_status') }}</div>
                    <div class="display-6 fw-bold text-capitalize">{{ $orders->first() ? __('ui.status_'.$orders->first()->status) : __('ui.no_order') }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="dashboard-stat h-100">
                    <div class="eyebrow">{{ __('ui.little_treat') }}</div>
                    <div class="text-muted small mt-2">{{ __('ui.ready_for_another') }}</div>
                    <a href="{{ route('menu') }}" class="fw-bold text-coffee text-decoration-none">{{ __('ui.browse_menu') }} →</a>
                </div>
            </div>
        </div>

        <div class="card summary-card p-4 p-md-5 mb-5">
            <span class="eyebrow">{{ __('ui.your_coffee_story') }}</span>
            <h3 class="fw-bold mt-2 mb-4">{{ __('ui.your_recent_orders') }}</h3>
            @if($orders->count())
                @foreach($orders as $order)
                    <div class="order-row">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <div class="fw-semibold">{{ __('ui.order_number', ['number' => $order->order_number]) }}</div>
                                <small class="text-muted">{{ $order->created_at?->copy()->timezone(config('app.business_timezone'))->format('d M Y, H:i') }}</small>
                            </div>
                            <span class="status-pill">{{ __('ui.status_'.$order->status) }}</span>
                        </div>
                        <div class="mt-3">
                            <ul class="mb-2">
                                @foreach($order->items as $item)
                                    <li>{{ $item->product->name }} x {{ $item->quantity }}</li>
                                @endforeach
                            </ul>
                            <div class="fw-bold">{{ __('ui.total') }}: Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
                            @if($order->payment)
                                <div class="small mt-2">
                                    {{ __('ui.qris_payment') }}:
                                    <span class="fw-semibold text-capitalize">{{ __('ui.status_'.$order->payment->payment_status) }}</span>
                                    @if($order->payment->payment_status === 'pending' && ! $order->payment->proof_image)
                                        · <a href="{{ route('checkout.payment', $order) }}" class="text-coffee">{{ __('ui.pay_now_upload_receipt') }}</a>
                                    @elseif($order->payment->payment_status === 'pending')
                                        · {{ __('ui.waiting_admin_approval') }}
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            @else
                <div class="empty-state">
                    <div class="empty-state-icon">♡</div>
                    <h3 class="h5 fw-bold">{{ __('ui.story_first_sip') }}</h3>
                    <p class="text-muted">{{ __('ui.order_saved_here') }}</p>
                    <a href="{{ route('menu') }}" class="btn btn-primary">{{ __('ui.explore_menu') }}</a>
                </div>
            @endif
        </div>
    </div>
@endsection
