@extends('layouts.admin')
@section('title', 'Categories')
@section('content')
<div class="admin-top"><h1>Categories</h1><a href="{{ route('admin.categories.create') }}" class="btn btn-primary">+ Add category</a></div>
<div class="table-wrap"><table class="table"><thead><tr><th>Category</th><th>Slug</th><th class="num">Products</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($categories as $c)
<tr><td><span style="font-size:22px">{{ $c->icon }}</span> <b>{{ $c->name }}</b></td><td class="muted">{{ $c->slug }}</td><td class="num">{{ $c->products_count }}</td>
<td>@if($c->is_active)<span class="badge badge-ok">Active</span>@else<span class="badge badge-bad">Hidden</span>@endif</td>
<td><div class="actions"><a class="btn btn-ghost btn-sm" href="{{ route('admin.categories.edit', $c) }}">Edit</a>
<form method="POST" action="{{ route('admin.categories.destroy', $c) }}" onsubmit="return confirm('Delete this category? Its products become uncategorised.')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" type="submit">Delete</button></form></div></td></tr>
@empty<tr><td colspan="5" class="muted text-center" style="padding:30px">No categories yet.</td></tr>@endforelse
</tbody></table></div>{{ $categories->links() }}
@endsection
