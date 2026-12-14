@extends('layouts.admin')
@section('title', $customer->name)
@section('content')
<div class="admin-top"><h1>{{ $customer->name }}</h1><a href="{{ route('admin.customers.index') }}" class="btn btn-ghost">← Customers</a></div>
<div class="panels">
    <div class="card"><h3 class="mb-2">Order history</h3>
        <div class="table-wrap"><table class="table"><thead><tr><th>Order</th><th>Date</th><th class="num">Total</th><th>Status</th><th>Payment</th></tr></thead><tbody>
        @forelse($orders as $o)<tr><td><a class="link" href="{{ route('admin.orders.show', $o) }}">{{ $o->order_number }}</a></td><td>{{ $o->created_at->format('d M Y') }}</td><td class="num">₹{{ number_format($o->total, 2) }}</td>
            <td>@include('partials.status-badge', ['status' => $o->status])</td><td>@include('partials.pay-badge', ['order' => $o])</td></tr>
        @empty<tr><td colspan="5" class="muted text-center">No orders.</td></tr>@endforelse</tbody></table></div>{{ $orders->links() }}</div>
    <div class="card"><h3 class="mb-2">Details</h3>
        <dl class="kv"><dt>Email</dt><dd>{{ $customer->email }}</dd><dt>Phone</dt><dd>{{ $customer->phone ?: '—' }}</dd><dt>Joined</dt><dd>{{ $customer->created_at->format('d M Y') }}</dd>
        <dt>Status</dt><dd>{{ $customer->is_active ? 'Active' : 'Deactivated' }}</dd>
        <dt>Address</dt><dd>@if($address){{ $address->address_line }}, {{ $address->city }}, {{ $address->state }} {{ $address->postal_code }}@else—@endif</dd></dl>
        <form method="POST" action="{{ route('admin.customers.toggle', $customer) }}" class="mt-2">@csrf @method('PATCH')
            <button class="btn {{ $customer->is_active ? 'btn-danger' : 'btn-primary' }}" type="submit">{{ $customer->is_active ? 'Deactivate account' : 'Activate account' }}</button></form></div>
</div>
@endsection
