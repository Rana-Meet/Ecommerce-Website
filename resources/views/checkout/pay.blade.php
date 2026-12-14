@extends('layouts.shop')
@section('title', 'Pay for order '.$order->order_number)

@section('content')
<div class="success-box card">
    <div class="tick" style="background:radial-gradient(circle,#8065ff40,#8065ff10);border-color:var(--accent)">💳</div>
    <h1 style="font:700 28px 'Space Grotesk'">Complete your payment</h1>
    <p class="muted mt-1">Order <b>{{ $order->order_number }}</b> · Amount to pay <b style="color:var(--cyan)">₹{{ number_format($order->total, 2) }}</b></p>
    <p class="muted mt-1" style="font-size:13px">Your order is reserved. It is confirmed only after the payment is verified.</p>

    <button id="payBtn" class="btn btn-primary mt-3" type="button">Pay ₹{{ number_format($order->total, 2) }} securely</button>
    <div class="mt-2"><a href="{{ route('account.orders.show', $order) }}" class="muted" style="font-size:13px">Pay later / cancel this order</a></div>
    <div id="payMsg" class="mt-2 error-text"></div>

    <form id="verifyForm" method="POST" action="{{ route('checkout.verify') }}" class="hidden">
        @csrf
        <input type="hidden" name="order" value="{{ $order->id }}">
        <input type="hidden" name="razorpay_order_id" id="f_order">
        <input type="hidden" name="razorpay_payment_id" id="f_payment">
        <input type="hidden" name="razorpay_signature" id="f_sig">
    </form>
</div>
@endsection

@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
(function () {
    var csrf = document.querySelector('meta[name="csrf-token"]').content;
    var btn = document.getElementById('payBtn'), msg = document.getElementById('payMsg');
    function open() {
        if (typeof Razorpay === 'undefined') { msg.textContent = 'Could not load the payment window. Check your internet connection and retry.'; return; }
        var rzp = new Razorpay({
            key: @json($razorpayKey),
            amount: {{ $amountPaise }},
            currency: 'INR',
            name: @json(config('shop.name')),
            description: 'Order {{ $order->order_number }}',
            order_id: @json($payment->razorpay_order_id),
            prefill: { name: @json($order->customer_name), email: @json($order->customer_email), contact: @json($order->customer_phone) },
            theme: { color: '#8065ff' },
            handler: function (r) {
                btn.disabled = true; btn.textContent = 'Verifying payment…';
                document.getElementById('f_order').value = r.razorpay_order_id;
                document.getElementById('f_payment').value = r.razorpay_payment_id;
                document.getElementById('f_sig').value = r.razorpay_signature;
                document.getElementById('verifyForm').submit();   // the SERVER verifies - the browser result is never trusted
            },
            modal: { ondismiss: function () { msg.textContent = 'Payment window closed. You can try again.'; } }
        });
        rzp.on('payment.failed', function (resp) {
            msg.textContent = (resp.error && resp.error.description) || 'Payment failed. You can try again.';
            fetch(@json(route('checkout.failed')), { method: 'POST', credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ order: {{ $order->id }}, reason: msg.textContent }) });
        });
        rzp.open();
    }
    btn.addEventListener('click', open);
    open();
})();
</script>
@endpush
