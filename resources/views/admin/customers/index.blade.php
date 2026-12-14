@extends('layouts.admin')
@section('title', 'Customers')
@section('content')
<div class="admin-top"><h1>Customers</h1></div>
<form class="filter-bar" method="GET"><div class="field"><label>Search</label><input type="text" name="q" value="{{ request('q') }}" placeholder="Name, email, phone"></div><button class="btn btn-ghost btn-sm" type="submit">Search</button></form>
<div class="table-wrap"><table class="table"><thead><tr><th>Customer</th><th>Phone</th><th>Joined</th><th class="num">Orders</th><th class="num">Spent (paid)</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($customers as $c)
<tr><td><a class="link" href="{{ route('admin.customers.show', $c) }}">{{ $c->name }}</a><br><small class="muted">{{ $c->email }}</small></td><td>{{ $c->phone ?: '—' }}</td><td>{{ $c->created_at->format('d M Y') }}</td>
<td class="num">{{ $c->orders_count }}</td><td class="num">₹{{ number_format($c->spent ?? 0, 2) }}</td>
<td>@if($c->is_active)<span class="badge badge-ok">Active</span>@else<span class="badge badge-bad">Deactivated</span>@endif</td>
<td><div class="actions"><a class="btn btn-ghost btn-sm" href="{{ route('admin.customers.show', $c) }}">View</a>
<form method="POST" action="{{ route('admin.customers.toggle', $c) }}">@csrf @method('PATCH')<button class="btn {{ $c->is_active ? 'btn-danger' : 'btn-ghost' }} btn-sm" type="submit">{{ $c->is_active ? 'Deactivate' : 'Activate' }}</button></form></div></td></tr>
@empty<tr><td colspan="7" class="muted text-center" style="padding:30px">No customers found.</td></tr>@endforelse
</tbody></table></div>{{ $customers->links() }}
@endsection
