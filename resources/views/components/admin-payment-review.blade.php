@if($order->payment)
    <div class="mt-3 p-3 rounded-3 bg-light">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="small">{{ $order->payment_method === 'cash' ? __('ui.in_store_cash_payment') : __('ui.qris_payment') }}</span>
            <span class="badge {{ $order->payment->payment_status === 'success' || $order->payment->payment_status === 'paid' ? 'bg-success' : ($order->payment->payment_status === 'failed' ? 'bg-danger' : 'bg-warning text-dark') }}">
                {{ __('ui.status_'.$order->payment->payment_status) }}
            </span>
        </div>
        <div class="small text-muted mt-2">
            {{ __('ui.transfer_amount') }}: <strong class="text-body">Rp {{ number_format($order->payment->amount, 0, ',', '.') }}</strong>
        </div>

        <div class="row g-3 mt-1">
            @if($order->payment->proof_image)
                <div class="col-sm-6">
                    <div class="small fw-semibold mb-2">{{ __('ui.customer_transfer_receipt') }}</div>
                    @php($paymentProofRoute = auth()->user()->role?->slug === 'cashier' ? 'cashier.payment-proof' : 'admin.payment-proof')
                    <a href="{{ route($paymentProofRoute, $order->payment) }}" target="_blank" rel="noopener" aria-label="{{ __('ui.open_receipt_for_order', ['number' => $order->order_number]) }}">
                        <img src="{{ route($paymentProofRoute, $order->payment) }}" alt="{{ __('ui.receipt_for_order', ['number' => $order->order_number]) }}" class="admin-payment-preview">
                    </a>
                    <a class="small d-inline-block mt-2" href="{{ route($paymentProofRoute, $order->payment) }}" target="_blank" rel="noopener">{{ __('ui.open_full_receipt') }} ↗</a>
                </div>
            @endif

            @if($order->getAttribute('order_type') !== 'pos' && file_exists(public_path(config('payments.qris_image'))))
                <div class="col-sm-6">
                    <div class="small fw-semibold mb-2">{{ __('ui.qris_code_used') }}</div>
                    <a href="{{ asset(config('payments.qris_image')) }}" target="_blank" rel="noopener" aria-label="{{ __('ui.open_full_qris') }}">
                        <img src="{{ asset(config('payments.qris_image')) }}" alt="{{ __('ui.qris_payment_code') }}" class="admin-payment-preview">
                    </a>
                    <a class="small d-inline-block mt-2" href="{{ asset(config('payments.qris_image')) }}" target="_blank" rel="noopener">{{ __('ui.open_full_qris') }} ↗</a>
                </div>
            @endif
        </div>

        @if($order->payment->payment_status === 'pending')
            @if($order->payment->proof_image && auth()->user()->role?->slug === 'admin')
                <div class="d-flex flex-wrap gap-3 mt-3">
                    <form method="POST" action="{{ route('admin.payment-approve', $order->payment) }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-success btn-lg px-4 shadow-sm border border-success-subtle text-white">{{ __('ui.approve_payment') }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.payment-reject', $order->payment) }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-lg px-4 shadow-sm border border-danger-subtle bg-white">{{ __('ui.reject_return_stock') }}</button>
                    </form>
                </div>
            @elseif(! $order->payment->proof_image)
                <div class="small text-muted mt-3">{{ __('ui.waiting_customer_receipt') }}</div>
            @endif
        @endif
    </div>
@endif
