@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="receipt-actions no-print d-flex justify-content-between flex-wrap gap-2 mb-4">
            <a href="{{ route('cashier.pos') }}" class="btn btn-outline-primary">{{ __('ui.new_sale') }}</a>
            <button type="button" class="btn btn-primary" onclick="window.print()">{{ __('ui.print_receipt') }}</button>
        </div>

        <article class="receipt-card">
            <header class="text-center border-bottom pb-4 mb-4">
                <div class="receipt-brand">AmpuCoffe</div>
                <div class="text-muted">{{ __('ui.in_store_sales_receipt') }}</div>
                <div class="small text-muted mt-2">{{ $order->created_at?->format('d M Y, H:i') }}</div>
            </header>

            <div class="row g-2 small mb-4">
                <div class="col-6 text-muted">{{ __('ui.receipt_number') }}</div>
                <div class="col-6 text-end fw-semibold">{{ $order->order_number }}</div>
                <div class="col-6 text-muted">{{ __('ui.customer') }}</div>
                <div class="col-6 text-end fw-semibold">{{ $order->getAttribute('customer_name') ?: ($order->customer?->name ?? __('ui.walk_in_customer')) }}</div>
                @php
                    $receiptType = (string) $order->getAttribute('order_type');
                @endphp
                @if(in_array($receiptType, ['qr_table', 'dine_in', 'take_away'], true))
                    <div class="col-6 text-muted">{{ __('ui.qr_order_type') }}</div>
                    <div class="col-6 text-end fw-semibold">{{ __('ui.qr_type_'.$receiptType) }}</div>
                    <div class="col-6 text-muted">{{ __('ui.qr_table_label') }}</div>
                    <div class="col-6 text-end fw-semibold">{{ $order->getAttribute('table_number') ?: '-' }}</div>
                @endif
                <div class="col-6 text-muted">{{ __('ui.cashier') }}</div>
                <div class="col-6 text-end fw-semibold">{{ $order->cashier?->name ?? __('ui.admin') }}</div>
                <div class="col-6 text-muted">{{ __('ui.payment') }}</div>
                <div class="col-6 text-end fw-semibold">{{ $order->payment_method === 'qris' ? __('ui.qr_paid_in_store') : __('ui.in_store_cash') }}</div>
            </div>

            <div class="receipt-table-head"><span>{{ __('ui.item') }}</span><span>{{ __('ui.qty') }}</span><span>{{ __('ui.amount') }}</span></div>
            @foreach($order->items as $item)
                <div class="receipt-item">
                    <span>{{ $item->product?->name ?? __('ui.product') }}<small class="d-block text-muted">{{ __('ui.rupiah_each', ['amount' => number_format($item->unit_price, 0, ',', '.')]) }}</small>@if($item->notes)<small class="d-block text-muted">{{ $item->notes }}</small>@endif</span>
                    <span class="text-center">{{ $item->quantity }}</span>
                    <strong class="text-end">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</strong>
                </div>
            @endforeach

            <div class="receipt-totals border-top mt-3 pt-3">
                <div><span>{{ __('ui.subtotal') }}</span><strong>Rp{{ number_format((float) $order->getAttribute('subtotal'), 0, ',', '.') }}</strong></div>
                <div><span>{{ __('ui.discount') }}</span><strong>− Rp{{ number_format((float) $order->getAttribute('discount_amount'), 0, ',', '.') }}</strong></div>
                <div><span>{{ __('ui.tax_rate_label', ['rate' => number_format((float) $order->getAttribute('tax_rate'), 2)]) }}</span></div>
                <div class="receipt-grand-total"><span>{{ __('ui.total_due') }}</span><strong>Rp{{ number_format($order->total_amount, 0, ',', '.') }}</strong></div>
                <div><span>{{ $order->payment_method === 'cash' ? __('ui.cash_received') : __('ui.qris_paid') }}</span><strong>Rp{{ number_format((float) $order->getAttribute('amount_received'), 0, ',', '.') }}</strong></div>
                <div><span>{{ __('ui.change') }}</span><strong>Rp{{ number_format((float) $order->getAttribute('change_amount'), 0, ',', '.') }}</strong></div>
            </div>

            @if($order->notes)
                <div class="small mt-4"><strong>{{ __('ui.notes') }}:</strong> {{ $order->notes }}</div>
            @endif

            <footer class="text-center border-top mt-4 pt-4 small text-muted">
                {{ __('ui.thank_you_visiting') }} <br>
                {{ __('ui.wifi_username') }}: <strong>AmpuCoffe - StarLink</strong> • {{ __('ui.wifi_password') }}: <strong>ampucoffe</strong>
            </footer>
        </article>
    </div>
@endsection
