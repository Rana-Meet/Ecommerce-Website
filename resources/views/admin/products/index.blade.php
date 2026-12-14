@extends('layouts.admin')
@section('title', 'Products')
@section('content')
<div class="admin-top"><h1>Products</h1><a href="{{ route('admin.products.create') }}" class="btn btn-primary">+ Add product</a></div>
<form class="filter-bar" method="GET">
    <div class="field"><label>Search</label><input type="text" name="q" value="{{ request('q') }}" placeholder="Name…"></div>
    <div class="field"><label>Category</label><select name="category"><option value="">All</option>@foreach($categories as $c)<option value="{{ $c->id }}" {{ request('category') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
    <div class="field"><label>Stock</label><select name="stock"><option value="">All</option><option value="low" {{ request('stock') === 'low' ? 'selected' : '' }}>Low stock</option></select></div>
    <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
</form>
<div class="table-wrap"><table class="table"><thead><tr><th>Product</th><th>Category</th><th class="num">Price</th><th class="num">Stock</th><th>Flags</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($products as $p)
<tr><td><div class="cell-prod"><span class="thumb-sm">@if($p->image_url)<img src="{{ $p->image_url }}" alt="">@else{{ $p->placeholder_icon }}@endif</span><b>{{ \Illuminate\Support\Str::limit($p->name, 40) }}</b></div></td>
    <td>{{ optional($p->category)->name ?: '—' }}</td>
    <td class="num">₹{{ number_format($p->final_price, 2) }}@if($p->has_discount)<br><small class="mrp">₹{{ number_format($p->price, 2) }}</small>@endif</td>
    <td class="num"><span class="badge {{ $p->stock == 0 ? 'badge-bad' : ($p->stock <= 5 ? 'badge-warn' : 'badge-ok') }}">{{ $p->stock }}</span></td>
    <td>@if($p->is_featured)<span class="badge badge-violet">Featured</span> @endif @if($p->is_trending)<span class="badge badge-info">Trending</span>@endif</td>
    <td>@if($p->is_active)<span class="badge badge-ok">Active</span>@else<span class="badge badge-bad">Hidden</span>@endif</td>
    <td><div class="actions"><a class="btn btn-ghost btn-sm" href="{{ route('admin.products.edit', $p) }}">Edit</a>
        <form method="POST" action="{{ route('admin.products.destroy', $p) }}" onsubmit="return confirm('Delete {{ addslashes($p->name) }}?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" type="submit">Delete</button></form></div></td></tr>
@empty<tr><td colspan="7" class="muted text-center" style="padding:30px">No products found.</td></tr>@endforelse
</tbody></table></div>
{{ $products->links() }}
@endsection
