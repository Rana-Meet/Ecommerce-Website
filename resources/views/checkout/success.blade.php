@extends('layouts.shop')
@section('title', 'Order confirmed | '.config('shop.name'))

@section('content')
<div class="success-box card">
    <div class="tick">✓</div>
    <h1 style="font:700 30px 'Space Grotesk'">Thank you, {{ $order->customer_name }}!</h1>
    <p class="muted mt-1">Your order <b style="color:var(--cyan)">{{ $order->order_number }}</b> has been placed.</p>
    <div class="status-line" style="justify-content:center;margin:14px 0">
        @include('partials.status-badge', ['status' => $order->status]) @include('partials.pay-badge', ['order' => $order])
    </div>
    <p class="muted">{{ $order->payment_mode === 'cod' ? 'Please keep ₹'.number_format($order->total, 2).' ready to pay on delivery.' : 'We have received your payment.' }}<br>A confirmation will be sent to {{ $order->customer_email }}.</p>
    <div class="table-wrap mt-2" style="text-align:left"><table class="table" style="min-width:0">
        @foreach($order->items as $i)<tr><td>{{ $i->product_name }} × {{ $i->quantity }}</td><td class="num">₹{{ number_format($i->line_total, 2) }}</td></tr>@endforeach
        <tr><td><b>Total</b></td><td class="num"><b>₹{{ number_format($order->total, 2) }}</b></td></tr></table></div>
    <div class="flex gap wrap mt-3" style="justify-content:center">
        <a href="{{ route('account.orders.show', $order) }}" class="btn btn-primary">Track order</a>
        <a href="{{ route('account.orders.invoice', $order) }}" class="btn btn-ghost">Download invoice</a>
        <a href="{{ route('products.index') }}" class="btn btn-ghost">Continue shopping</a>
    </div>
</div>
@endsection
