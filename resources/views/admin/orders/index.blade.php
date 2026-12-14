@extends('layouts.admin')
@section('title', 'Orders')
@section('content')
<div class="admin-top"><h1>Orders</h1></div>
<form class="filter-bar" method="GET">
    <div class="field"><label>Search</label><input type="text" name="q" value="{{ request('q') }}" placeholder="Order no, name, email, phone"></div>
    <div class="field"><label>Status</label><select name="status"><option value="">All</option>@foreach($statuses as $s)<option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>@endforeach</select></div>
    <div class="field"><label>Payment</label><select name="payment"><option value="">All</option>@foreach(['pending','paid','failed','refund_pending','refunded','cancelled'] as $s)<option value="{{ $s }}" {{ request('payment') === $s ? 'selected' : '' }}>{{ ucwords(str_replace('_',' ',$s)) }}</option>@endforeach</select></div>
    <div class="field"><label>From</label><input type="date" name="from" value="{{ request('from') }}"></div>
    <div class="field"><label>To</label><input type="date" name="to" value="{{ request('to') }}"></div>
    <button class="btn btn-ghost btn-sm" type="submit">Filter</button><a class="btn btn-ghost btn-sm" href="{{ route('admin.orders.index') }}">Reset</a>
</form>
<div class="table-wrap"><table class="table"><thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Items</th><th class="num">Total</th><th>Status</th><th>Payment</th><th></th></tr></thead><tbody>
@forelse($orders as $o)
<tr><td><a class="link" href="{{ route('admin.orders.show', $o) }}">{{ $o->order_number }}</a></td><td>{{ $o->display_name }}<br><small class="muted">{{ $o->customer_email ?: optional($o->user)->email }}</small></td>
<td>{{ $o->created_at->format('d M Y') }}</td><td>{{ $o->items_count }}</td><td class="num">₹{{ number_format($o->total, 2) }}</td>
<td>@include('partials.status-badge', ['status' => $o->status])</td><td>@include('partials.pay-badge', ['order' => $o])</td>
<td><a class="btn btn-ghost btn-sm" href="{{ route('admin.orders.show', $o) }}">Open</a></td></tr>
@empty<tr><td colspan="8" class="muted text-center" style="padding:30px">No orders match.</td></tr>@endforelse
</tbody></table></div>{{ $orders->links() }}
@endsection
