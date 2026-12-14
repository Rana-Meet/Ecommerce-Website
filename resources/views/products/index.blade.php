@extends('layouts.shop')
@section('title', 'Shop | '.config('shop.name'))

@section('content')
<div class="page-head">
    <div class="breadcrumb"><a href="{{ route('home') }}">Home</a> / Shop @if($activeCategory) / {{ $activeCategory->name }} @endif</div>
    <h1>{{ $activeCategory ? $activeCategory->name : (!empty($filters['q']) ? 'Search results' : 'All Products') }}</h1>
</div>

<div class="catalogue">
    <aside class="filters glass">
        <form method="GET" action="{{ route('products.index') }}">
            <h4>Search</h4>
            <div class="field"><input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Product name…" maxlength="100"></div>
            <h4>Price (₹)</h4>
            <div class="grid-2">
                <div class="field"><input type="number" name="min" min="0" value="{{ $filters['min'] ?? '' }}" placeholder="Min"></div>
                <div class="field"><input type="number" name="max" min="0" value="{{ $filters['max'] ?? '' }}" placeholder="Max"></div>
            </div>
            <label class="check mb-2"><input type="checkbox" name="stock" value="1" {{ !empty($filters['stock']) ? 'checked' : '' }}> In stock only</label>
            @if(!empty($filters['category']))<input type="hidden" name="category" value="{{ $filters['category'] }}">@endif
            <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
            <button class="btn btn-primary btn-block btn-sm" type="submit">Apply filters</button>
        </form>
        <h4>Categories</h4>
        <a class="opt {{ empty($filters['category']) ? 'active' : '' }}" href="{{ route('products.index', array_filter(['q' => $filters['q'] ?? null, 'sort' => $filters['sort']])) }}">All</a>
        @foreach($categories as $c)
            <a class="opt {{ ($filters['category'] ?? null) == $c->id ? 'active' : '' }}" href="{{ route('products.index', array_filter(['category' => $c->id, 'q' => $filters['q'] ?? null, 'sort' => $filters['sort']])) }}"><span>{{ $c->icon }} {{ $c->name }}</span></a>
        @endforeach
    </aside>

    <section>
        <div class="toolbar">
            <div class="muted">{{ $products->total() }} product(s) @if(!empty($filters['q'])) for <span class="chip">“{{ $filters['q'] }}” <a href="{{ route('products.index', array_filter(['category' => $filters['category'] ?? null])) }}">×</a></span>@endif</div>
            <form method="GET" action="{{ route('products.index') }}">
                @foreach(['q','category','min','max','stock'] as $k)@if(!empty($filters[$k]))<input type="hidden" name="{{ $k }}" value="{{ $filters[$k] }}">@endif @endforeach
                <select name="sort" onchange="this.form.submit()" aria-label="Sort">
                    @foreach(['latest' => 'Latest', 'popular' => 'Popular', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low'] as $v => $l)
                        <option value="{{ $v }}" {{ $filters['sort'] === $v ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="product-grid">
            @forelse($products as $product) @include('partials.product-card')
            @empty
                <div class="empty-state"><div class="empty-icon">🔍</div><h3>No products found</h3><p class="muted mt-1">Try a different search or clear the filters.</p>
                    <a href="{{ route('products.index') }}" class="btn btn-primary mt-2">Clear filters</a></div>
            @endforelse
        </div>
        {{ $products->links() }}
    </section>
</div>
@endsection
