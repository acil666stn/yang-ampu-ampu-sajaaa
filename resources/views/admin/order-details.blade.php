@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <span class="eyebrow">{{ __('ui.online_order') }}</span>
                <h1 class="h2 fw-bold mb-0">{{ __('ui.order_number', ['number' => $order->order_number]) }}</h1>
                <div class="text-muted mt-1">{{ $order->created_at?->format('d M Y, H:i') }}</div>
            </div>
            <a href="{{ auth()->user()->role?->slug === 'cashier' ? route('cashier.orders') : route('admin.orders') }}" class="btn btn-outline-primary btn-lg px-4">{{ __('ui.back_to_orders') }}</a>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card summary-card p-4 p-md-5 mb-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                        <h2 class="h4 fw-bold mb-0">{{ __('ui.items_ordered') }}</h2>
                        <span class="status-pill">{{ __('ui.status_'.$order->status) }}</span>
                    </div>
                    @foreach($order->items as $item)
                        <div class="d-flex justify-content-between align-items-center gap-3 py-3 border-bottom">
                            <div>
                                <div class="fw-semibold">{{ $item->product?->name ?? __('ui.product_unavailable') }}</div>
                                <small class="text-muted">{{ $item->quantity }} × Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</small>
                            </div>
                            <strong>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</strong>
                        </div>
                    @endforeach
                    <div class="d-flex justify-content-between fw-bold fs-5 mt-4">
                        <span>{{ __('ui.total') }}</span>
                        <span>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="card summary-card p-4 p-md-5">
                    <h2 class="h4 fw-bold mb-3">{{ __('ui.customer_delivery_info') }}</h2>
                    <div class="d-flex flex-column gap-2">
                        <div><strong>{{ __('ui.customer') }}:</strong> {{ $order->getAttribute('customer_name') ?: ($order->customer?->name ?? __('ui.guest')) }}</div>
                        @if($order->customer?->email)
                            <div><strong>{{ __('ui.email') }}:</strong> {{ $order->customer->email }}</div>
                        @endif
                    </div>
                    @if($order->notes)
                        <div class="mt-3">
                            <div class="fw-semibold mb-2">{{ __('ui.contact_shipping_notes') }}</div>
                            <div class="p-3 bg-light rounded-3">
                                @foreach(explode('|', $order->notes) as $detail)
                                    @php($parts = explode(':', trim($detail), 2))
                                    <div class="py-1 text-break">
                                        <strong>{{ trim($parts[0]) }}:</strong>
                                        @if(isset($parts[1]) && strcasecmp(trim($parts[0]), 'WhatsApp') === 0 && $order->whatsappConfirmationUrl())
                                            <a href="{{ $order->whatsappConfirmationUrl() }}" target="_blank" rel="noopener noreferrer">{{ trim($parts[1]) }}</a>
                                        @else
                                            {{ isset($parts[1]) ? trim($parts[1]) : '—' }}
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            @if($order->whatsappConfirmationUrl())
                                <a href="{{ $order->whatsappConfirmationUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-success mt-3">
                                    {{ __('ui.confirm_order_whatsapp') }}
                                </a>
                            @endif
                        </div>
                    @else
                        <p class="text-muted mb-0">{{ __('ui.no_customer_details') }}</p>
                    @endif
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card summary-card p-4 p-md-5">
                    <h2 class="h4 fw-bold mb-3">{{ __('ui.payment_information') }}</h2>
                    @if($order->payment)
                        <p><strong>{{ __('ui.method') }}:</strong> {{ strtoupper($order->payment->payment_method ?? $order->payment_method ?? 'QRIS') }}</p>
                        <p><strong>{{ __('ui.payment_status') }}:</strong> {{ __('ui.status_'.$order->payment->payment_status) }}</p>
                        <p><strong>{{ __('ui.amount') }}:</strong> Rp {{ number_format((float) $order->payment->amount, 0, ',', '.') }}</p>
                        @if($order->payment->proof_image)
                            <a href="{{ auth()->user()->role?->slug === 'cashier' ? route('cashier.payment-proof', $order->payment) : route('admin.payment-proof', $order->payment) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-lg w-100 mt-2">{{ __('ui.view_payment_receipt') }}</a>
                        @else
                            <p class="text-muted mb-0">{{ __('ui.customer_receipt_not_uploaded') }}</p>
                        @endif
                    @else
                        <p class="text-muted mb-0">{{ __('ui.no_payment_record') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
