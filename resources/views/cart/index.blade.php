@extends('layouts.shop')
@section('title', 'Your Cart | '.config('shop.name'))

@section('content')
<div class="page-head"><h1>Shopping Cart</h1></div>

@if($lines->isEmpty())
    <div class="section"><div class="empty-state"><div class="empty-icon">🛒</div><h2>Your cart is empty</h2>
        <p class="muted mt-1">Looks like you have not added anything yet.</p>
        <a href="{{ route('products.index') }}" class="btn btn-primary mt-2">Start shopping →</a></div></div>
@else
<div class="cart-layout" data-cart-page>
    <div class="card">
        @foreach($lines as $l)
            @php $p = $l->product; @endphp
            <div class="cart-line" data-line="{{ $p->id }}" data-update-url="{{ route('cart.update', $p) }}" data-remove-url="{{ route('cart.remove', $p) }}">
                <a href="{{ route('products.show', $p) }}" class="thumb">
                    @if($p->image_url)<img src="{{ $p->image_url }}" alt="{{ $p->name }}">@else{{ $p->placeholder_icon }}@endif
                </a>
                <div>
                    <h3><a href="{{ route('products.show', $p) }}">{{ $p->name }}</a></h3>
                    <div class="price-row" style="margin:4px 0 8px"><span class="price" style="font-size:16px">₹{{ number_format($l->unit_price, 2) }}</span>
                        @if($p->has_discount)<span class="mrp">₹{{ number_format($l->mrp, 2) }}</span>@endif</div>
                    <div class="qty"><button type="button" data-dec>−</button>
                        <input type="number" data-qty value="{{ $l->quantity }}" min="0" max="{{ min($p->stock, config('shop.max_qty_per_item')) }}" aria-label="Quantity">
                        <button type="button" data-inc>+</button></div>
                    <div><button type="button" class="link-remove" data-remove>Remove</button></div>
                    @if(!$l->is_available)<div class="line-warn">⚠️ {{ $l->available > 0 ? 'Only '.$l->available.' in stock - please reduce the quantity.' : 'Out of stock - please remove this item.' }}</div>@endif
                </div>
                <div class="line-total" data-line-total>₹{{ number_format($l->line_total, 2) }}</div>
            </div>
        @endforeach
    </div>

    <aside class="card summary">
        <h3>Order summary</h3>
        <div class="sum-row"><span>Subtotal (<span data-sum-items>{{ $totals['items'] }}</span> items)</span><span data-sum-subtotal>₹{{ number_format($totals['subtotal'], 2) }}</span></div>
        <div class="sum-row"><span>Discount</span><span class="save" data-sum-discount>− ₹{{ number_format($totals['discount'], 2) }}</span></div>
        <div class="sum-row"><span>Shipping</span><span data-sum-shipping>@if($totals['shipping'] > 0)₹{{ number_format($totals['shipping'], 2) }}@else<span class="save">FREE</span>@endif</span></div>
        <div class="free-ship {{ $totals['free_shipping_left'] > 0 ? '' : 'hidden' }}" data-free-ship>🚚 Add ₹{{ number_format($totals['free_shipping_left'], 2) }} more for FREE shipping</div>
        <div class="sum-row total"><span>Total</span><span data-sum-total>₹{{ number_format($totals['total'], 2) }}</span></div>
        <a href="{{ route('checkout.show') }}" class="btn btn-primary btn-block mt-2">Proceed to checkout →</a>
        @guest<p class="muted mt-1" style="font-size:12.5px;text-align:center">You will be asked to log in or register to place the order. Your cart is kept.</p>@endguest
        <a href="{{ route('products.index') }}" class="btn btn-ghost btn-block mt-1">Continue shopping</a>
    </aside>
</div>
@endif
@endsection
