@extends('layouts.shop')

@section('content')
{{-- HERO SLIDER --}}
<section class="hero-slider">
    <button class="slider-arrow prev" type="button" aria-label="Previous">‹</button>
    <button class="slider-arrow next" type="button" aria-label="Next">›</button>
    <div class="slides">
        <div class="slide active">
            <div class="slide-content">
                <div class="eyebrow">✦ The future of technology</div>
                <h1>Upgrade Your<br>World With <span>Tech.</span></h1>
                <p class="lead">Discover amazing electronics, modern gadgets and everyday technology. Find everything you need to upgrade your lifestyle.</p>
                <a href="{{ route('products.index') }}" class="btn btn-primary">Explore Products →</a>
            </div>
            <div class="hero-visual">
                <div class="glow-circle"><span class="hero-emoji">🎧</span></div>
                <div class="floating-card card-one">⚡ Next Generation Tech</div>
                <div class="floating-card card-two">✨ Smart Shopping</div>
                <span class="orb o1"></span><span class="orb o2"></span><span class="orb o3"></span>
            </div>
        </div>

        @foreach($slides as $s)
            @php $p = $s['product']; @endphp
            <div class="slide">
                <div class="slide-content">
                    <div class="eyebrow">{{ ['offer' => '🔥 Special offer', 'new' => '✦ New arrival', 'best' => '🏆 Best seller'][$s['type']] }}</div>
                    <h1>{{ \Illuminate\Support\Str::limit($p->name, 38) }}</h1>
                    <div class="price-line">₹{{ number_format($p->final_price, 2) }} @if($p->has_discount)<s>₹{{ number_format($p->price, 2) }}</s> <span class="off">{{ $p->discount_percent }}% OFF</span>@endif</div>
                    <a href="{{ route('products.show', $p) }}" class="btn btn-primary">Shop now →</a>
                </div>
                <div class="hero-visual">
                    <div class="glow-circle">
                        @if($p->image_url)<img src="{{ $p->image_url }}" alt="{{ $p->name }}">@else<span class="hero-emoji">{{ $p->placeholder_icon }}</span>@endif
                    </div>
                    <span class="orb o1"></span><span class="orb o2"></span>
                </div>
            </div>
        @endforeach
    </div>
    <div class="slider-dots"></div>
</section>

<div class="features">
    <div class="feature glass"><span class="ic">🚚</span><div><b>Free shipping</b><small>On orders over ₹{{ number_format(config('shop.free_shipping_threshold'), 0) }}</small></div></div>
    <div class="feature glass"><span class="ic">🔒</span><div><b>Secure payments</b><small>Razorpay &amp; Cash on Delivery</small></div></div>
    <div class="feature glass"><span class="ic">↩️</span><div><b>Easy cancellation</b><small>Cancel before it ships</small></div></div>
    <div class="feature glass"><span class="ic">🛡️</span><div><b>Genuine products</b><small>Quality electronics</small></div></div>
</div>

{{-- CATEGORIES --}}
@if($categories->count())
<section class="section reveal" id="categories">
    <div class="section-heading">
        <div><div class="section-label">Explore collection</div><h2 class="section-title">Shop By Category</h2></div>
        <a class="link-more" href="{{ route('products.index') }}">All products →</a>
    </div>
    <div class="categories">
        @foreach($categories as $c)
            <a href="{{ route('products.index', ['category' => $c->id]) }}" class="category-card">
                <span class="category-icon">{{ $c->icon ?: '📦' }}</span>
                <h3>{{ $c->name }}</h3><small>{{ $c->products_count }} product(s)</small>
            </a>
        @endforeach
    </div>
</section>
@endif

@php
    $blocks = [
        ['Featured Products', 'Hand-picked for you', $featured, 'products-section alt', null],
        ['Trending Now', 'What everyone is buying', $trending, 'products-section', null],
        ['Special Offers', 'Best discounts today', $offers, 'products-section alt', 'popular'],
        ['Best Sellers', 'Customer favourites', $bestSellers, 'products-section', 'popular'],
        ['Latest Products', 'Fresh in the store', $latest, 'products-section alt', 'latest'],
    ];
@endphp
@foreach($blocks as [$title, $sub, $list, $class, $sort])
    @if($list->count())
    <section class="section {{ $class }}">
        <div class="section-heading reveal">
            <div><div class="section-label">{{ $sub }}</div><h2 class="section-title">{{ $title }}</h2></div>
            <a class="link-more" href="{{ route('products.index', $sort ? ['sort' => $sort] : []) }}">View all →</a>
        </div>
        <div class="product-grid">@foreach($list as $product) @include('partials.product-card') @endforeach</div>
    </section>
    @endif
@endforeach

@if($latest->isEmpty())
    <section class="section"><div class="empty-state"><div class="empty-icon">🛍️</div><h2>No products yet</h2>
        <p class="muted mt-1">Add your first product from the admin panel.</p>
        <a href="{{ route('admin.login') }}" class="btn btn-primary mt-2">Go to admin →</a></div></section>
@endif

<section class="promo reveal">
    <div><div class="section-label">Discover more</div><h2>Technology That Moves You.</h2><p>Make your everyday life smarter with amazing electronics.</p></div>
    <a href="{{ route('products.index') }}">Explore collection →</a>
</section>
@endsection
