<div class="product-card reveal">
    @if($product->has_discount)<span class="badge badge-sale">{{ $product->discount_percent }}% OFF</span>@endif
    @if(!$product->in_stock)<span class="badge badge-out">Out of stock</span>
    @elseif($product->is_trending)<span class="badge badge-hot">🔥 Trending</span>@endif

    <a href="{{ route('products.show', $product) }}" class="product-image {{ $product->image_url ? 'skeleton' : '' }}">
        @if($product->image_url)<img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy">@endif
        <span class="image-fallback" style="{{ $product->image_url ? 'display:none' : '' }}">{{ $product->placeholder_icon }}</span>
    </a>

    @if($product->category)<div class="cat">{{ $product->category->name }}</div>@endif
    <h3><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></h3>

    <div class="price-row">
        <span class="price">₹{{ number_format($product->final_price, 2) }}</span>
        @if($product->has_discount)<span class="mrp">₹{{ number_format($product->price, 2) }}</span>@endif
    </div>

    <form action="{{ route('cart.add', $product) }}" method="POST" data-add-cart>
        @csrf
        <button type="submit" class="add-btn" {{ $product->in_stock ? '' : 'disabled' }}>{{ $product->in_stock ? 'Add To Cart +' : 'Out of stock' }}</button>
    </form>
</div>
