<aside class="glass side-nav">
    <a href="{{ route('account.profile') }}" class="{{ request()->routeIs('account.profile') ? 'active' : '' }}">👤 My Profile</a>
    <a href="{{ route('account.orders') }}" class="{{ request()->routeIs('account.orders*') ? 'active' : '' }}">📦 My Orders</a>
    <a href="{{ route('cart.index') }}">🛒 Cart</a>
</aside>
