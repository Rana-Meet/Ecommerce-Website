@extends('layouts.shop')
@section('title', 'Order '.$order->order_number)
@section('content')
@php
    $steps = ['pending' => 'Placed', 'confirmed' => 'Confirmed', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
    $keys = array_keys($steps); $pos = array_search($order->status, $keys); $pos = $pos === false ? -1 : $pos;
@endphp
<div class="page-head"><div class="breadcrumb"><a href="{{ route('account.orders') }}">My orders</a> / {{ $order->order_number }}</div>
    <h1>Order {{ $order->order_number }}</h1></div>
<div class="account-layout">
    @include('account._nav')
    <div>
        <div class="card mb-2">
            <div class="flex between wrap gap items-center"><div class="status-line">@include('partials.status-badge', ['status' => $order->status]) @include('partials.pay-badge', ['order' => $order])</div>
                <span class="muted">Placed {{ $order->created_at->format('d M Y, h:i A') }}</span></div>

            @if($order->status === 'cancelled')
                <div class="cancelled-banner">This order was cancelled{{ $order->cancelled_at ? ' on '.$order->cancelled_at->format('d M Y') : '' }}.
                    @if($order->payment_status === 'refund_pending') Your refund is being processed. @endif</div>
            @else
                <div class="tracker">
                    <div class="fill" style="width: {{ $pos <= 0 ? 0 : ($pos / (count($keys) - 1)) * 84 }}%"></div>
                    @foreach($steps as $k => $label)
                        <div class="step {{ array_search($k, $keys) <= $pos ? 'done' : '' }} {{ $k === $order->status ? 'current' : '' }}"><div class="dot">{{ array_search($k, $keys) <= $pos ? '✓' : $loop->iteration }}</div>{{ $label }}</div>
                    @endforeach
                </div>
            @endif

            <div class="flex gap wrap mt-2">
                @if($order->awaitsPayment())<a href="{{ route('checkout.pay', $order) }}" class="btn btn-primary">💳 {{ $order->payment_status === 'failed' ? 'Retry payment' : 'Pay now' }}</a>@endif
                <a href="{{ route('account.orders.invoice', $order) }}" class="btn btn-ghost">⬇ Invoice (PDF)</a>
                @if($order->isCancellable())
                    <form method="POST" action="{{ route('account.orders.cancel', $order) }}" onsubmit="return confirm('Cancel this order?')">@csrf
                        <button class="btn btn-danger" type="submit">Cancel order</button></form>
                @endif
            </div>
        </div>

        <div class="table-wrap mb-2"><table class="table">
            <thead><tr><th>Item</th><th class="num">Price</th><th class="num">Qty</th><th class="num">Total</th></tr></thead>
            <tbody>@foreach($order->items as $i)
                <tr><td><div class="cell-prod"><span class="thumb-sm">@if($i->image_url)<img src="{{ $i->image_url }}" alt="">@else📦@endif</span>
                    @if($i->product)<a class="link" href="{{ route('products.show', $i->product) }}">{{ $i->product_name }}</a>@else{{ $i->product_name }}@endif</div></td>
                    <td class="num">₹{{ number_format($i->unit_price, 2) }}</td><td class="num">{{ $i->quantity }}</td><td class="num">₹{{ number_format($i->line_total, 2) }}</td></tr>
            @endforeach</tbody></table></div>

        <div class="grid-2" style="gap:20px">
            <div class="card"><h3 class="mb-2">Delivery address</h3>
                <p>{{ $order->customer_name }}<br>{{ $order->shipping_address }}<br>{{ $order->city }}, {{ $order->state }} {{ $order->postal_code }}<br>📞 {{ $order->customer_phone }}</p></div>
            <div class="card summary" style="position:static"><h3>Payment summary</h3>
                <div class="sum-row"><span>Subtotal</span><span>₹{{ number_format($order->subtotal, 2) }}</span></div>
                <div class="sum-row"><span>Discount</span><span class="save">− ₹{{ number_format($order->discount_total, 2) }}</span></div>
                <div class="sum-row"><span>Shipping</span><span>{{ $order->shipping_amount > 0 ? '₹'.number_format($order->shipping_amount, 2) : 'FREE' }}</span></div>
                <div class="sum-row total"><span>Total</span><span>₹{{ number_format($order->total, 2) }}</span></div></div>
        </div>
    </div>
</div>
@endsection
