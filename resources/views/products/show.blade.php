@extends('layouts.shop')
@section('title', $product->name.' | '.config('shop.name'))

@section('content')
<div class="page-head">
    <div class="breadcrumb"><a href="{{ route('home') }}">Home</a> / <a href="{{ route('products.index') }}">Shop</a>
        @if($product->category) / <a href="{{ route('products.index', ['category' => $product->category_id]) }}">{{ $product->category->name }}</a>@endif</div>
</div>

<div class="product-page">
    <div class="gallery">
        <div class="main">
            @if($product->has_discount)<span class="badge badge-sale">{{ $product->discount_percent }}% OFF</span>@endif
            @if($gallery->count())<img src="{{ $gallery->first() }}" alt="{{ $product->name }}">@else<span class="hero-emoji">{{ $product->placeholder_icon }}</span>@endif
        </div>
        @if($gallery->count() > 1)
            <div class="thumbs">@foreach($gallery as $i => $url)<button type="button" data-src="{{ $url }}" class="{{ $i === 0 ? 'active' : '' }}"><img src="{{ $url }}" alt=""></button>@endforeach</div>
        @endif
    </div>

    <div class="p-info">
        @if($product->category)<span class="badge badge-violet">{{ $product->category->icon }} {{ $product->category->name }}</span>@endif
        <h1>{{ $product->name }}</h1>
        <div class="price-row">
            <span class="price">₹{{ number_format($product->final_price, 2) }}</span>
            @if($product->has_discount)<span class="mrp">₹{{ number_format($product->price, 2) }}</span><span class="off">Save {{ $product->discount_percent }}%</span>@endif
        </div>

        @if($product->stock <= 0)<span class="badge badge-bad">Out of stock</span>
        @elseif($product->stock <= 5)<span class="badge badge-warn">Only {{ $product->stock }} left!</span>
        @else<span class="badge badge-ok">In stock</span>@endif

        <p class="p-desc">{!! nl2br(e($product->description)) !!}</p>

        @if($product->in_stock)
        <form action="{{ route('cart.add', $product) }}" method="POST" data-add-cart>
            @csrf
            <div class="buy-row">
                <div class="qty"><button type="button" data-dec>−</button>
                    <input type="number" name="quantity" value="1" min="1" max="{{ min($product->stock, config('shop.max_qty_per_item')) }}" aria-label="Quantity">
                    <button type="button" data-inc>+</button></div>
                <button type="submit" class="btn btn-primary add-btn" style="width:auto;padding:13px 30px">Add To Cart +</button>
                <a href="{{ route('cart.index') }}" class="btn btn-ghost">View cart</a>
            </div>
        </form>
        @endif
        <p class="muted mt-2" style="font-size:13px">🚚 Free shipping over ₹{{ number_format(config('shop.free_shipping_threshold'), 0) }} · 🔒 Secure checkout</p>
    </div>
</div>

@if($related->count())
<section class="section products-section alt">
    <div class="section-heading"><div><div class="section-label">You may also like</div><h2 class="section-title">Related products</h2></div></div>
    <div class="product-grid">@foreach($related as $product) @include('partials.product-card') @endforeach</div>
</section>
@endif
@endsection
