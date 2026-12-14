@extends('layouts.admin')
@section('title', 'Order '.$order->order_number)
@section('content')
<div class="admin-top"><h1>Order {{ $order->order_number }}</h1><a href="{{ route('admin.orders.index') }}" class="btn btn-ghost">← Orders</a></div>
<div class="panels">
    <div>
        <div class="table-wrap mb-2"><table class="table"><thead><tr><th>Product</th><th class="num">Price</th><th class="num">Qty</th><th class="num">Total</th></tr></thead><tbody>
        @forelse($order->items as $i)
            <tr><td><div class="cell-prod"><span class="thumb-sm">@if($i->image_url)<img src="{{ $i->image_url }}" alt="">@else📦@endif</span>{{ $i->product_name }}</div></td>
            <td class="num">₹{{ number_format($i->unit_price, 2) }}</td><td class="num">{{ $i->quantity }}</td><td class="num">₹{{ number_format($i->line_total, 2) }}</td></tr>
        @empty<tr><td colspan="4" class="muted">Legacy order without item details.</td></tr>@endforelse
        </tbody></table></div>
        <div class="card"><dl class="kv">
            <dt>Subtotal</dt><dd>₹{{ number_format($order->subtotal, 2) }}</dd><dt>Discount</dt><dd>− ₹{{ number_format($order->discount_total, 2) }}</dd>
            <dt>Shipping</dt><dd>₹{{ number_format($order->shipping_amount, 2) }}</dd><dt><b>Total</b></dt><dd><b>₹{{ number_format($order->total, 2) }}</b></dd></dl></div>
    </div>
    <div>
        <div class="card mb-2"><h3 class="mb-2">Status</h3>
            <div class="status-line mb-2">@include('partials.status-badge', ['status' => $order->status]) @include('partials.pay-badge', ['order' => $order])</div>
            @if($order->allowedNextStatuses())
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="flex gap">@csrf @method('PATCH')
                    <select name="status" class="input" style="padding:10px;background:var(--surface);border:1px solid #ffffff22;border-radius:9px">@foreach($order->allowedNextStatuses() as $s)<option value="{{ $s }}">{{ ucfirst($s) }}</option>@endforeach</select>
                    <button class="btn btn-primary btn-sm" type="submit">Update</button></form>
            @else<p class="muted">No further status changes.</p>@endif
            @if($order->isCancellable())
                <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="mt-2" onsubmit="return confirm('Cancel this order and restore stock?')">@csrf<button class="btn btn-danger btn-sm" type="submit">Cancel order</button></form>
            @endif
            @if($order->payment_status === 'refund_pending')
                <div class="alert alert-warning mt-2">Paid online - refund it in the Razorpay dashboard, then mark it here.</div>
                <form method="POST" action="{{ route('admin.orders.refunded', $order) }}">@csrf<button class="btn btn-ghost btn-sm" type="submit">Mark as refunded</button></form>
            @endif
        </div>
        <div class="card mb-2"><h3 class="mb-2">Customer</h3>
            <p>{{ $order->display_name }}<br>{{ $order->customer_email ?: optional($order->user)->email }}<br>{{ $order->customer_phone }}</p>
            @if($order->user)<a class="link-more" href="{{ route('admin.customers.show', $order->user) }}">View customer →</a>@endif</div>
        <div class="card mb-2"><h3 class="mb-2">Delivery address</h3><p>{{ $order->shipping_address ?: '—' }}<br>{{ $order->city }} {{ $order->state }} {{ $order->postal_code }}</p>
            @if($order->notes)<p class="muted mt-1">Note: {{ $order->notes }}</p>@endif</div>
        <div class="card"><h3 class="mb-2">Payment</h3><p>{{ $order->payment_label }}</p>
            @foreach($order->payments as $p)<p class="muted" style="font-size:12.5px;word-break:break-all">{{ ucfirst($p->status) }} · ₹{{ number_format($p->amount, 2) }}@if($p->razorpay_payment_id)<br>Payment ID: {{ $p->razorpay_payment_id }}@endif @if($p->failure_reason)<br>Reason: {{ $p->failure_reason }}@endif</p>@endforeach</div>
    </div>
</div>
@endsection
