@extends('layouts.shop')
@section('title', 'My Orders | '.config('shop.name'))
@section('content')
<div class="page-head"><h1>My Orders</h1></div>
<div class="account-layout">
    @include('account._nav')
    <div>
        @if($orders->isEmpty())
            <div class="empty-state"><div class="empty-icon">📦</div><h3>No orders yet</h3><a href="{{ route('products.index') }}" class="btn btn-primary mt-2">Start shopping</a></div>
        @else
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th>Payment</th><th></th></tr></thead>
                <tbody>@foreach($orders as $o)
                    <tr><td><a class="link" href="{{ route('account.orders.show', $o) }}">{{ $o->order_number }}</a></td>
                        <td>{{ $o->created_at->format('d M Y') }}</td><td>{{ $o->items_count }}</td><td class="num">₹{{ number_format($o->total, 2) }}</td>
                        <td>@include('partials.status-badge', ['status' => $o->status])</td>
                        <td>@include('partials.pay-badge', ['order' => $o])</td>
                        <td><a class="btn btn-ghost btn-sm" href="{{ route('account.orders.show', $o) }}">View</a></td></tr>
                @endforeach</tbody></table></div>
            {{ $orders->links() }}
        @endif
    </div>
</div>
@endsection
