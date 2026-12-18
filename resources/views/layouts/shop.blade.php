<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('shop.name').' | Electronics')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/shop.css') }}?v={{ @filemtime(public_path('css/shop.css')) }}">
    @stack('head')
</head>
<body>
<div class="page-loader"><div class="ring"></div></div>

<nav class="navbar nexora-animated-navbar">
    
        <a href="{{ route('home') }}" class="logo nexora-logo">
            <span class="nexora-icon">
                <svg viewBox="0 0 48 48" fill="none">
                    <path d="M10 38V10L38 38V10"
                        stroke="currentColor"
                        stroke-width="7"
                        stroke-linecap="round"
                        stroke-linejoin="round"/>
                </svg>
            </span>

            <span class="nexora-name">
                NEXORA<span class="nexora-shop">SHOP</span><span class="nexora-dot">.</span>
            </span>
        </a>


    <div class="nav-links">
        <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Home</a>
        <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.*') ? 'active' : '' }}">Shop</a>
        @foreach($navCategories->take(3) as $c)
            <a href="{{ route('products.index', ['category' => $c->id]) }}">{{ $c->name }}</a>
        @endforeach
        <a href="#footer">Contact</a>
    </div>

    <form class="search-box" action="{{ route('products.index') }}" method="GET" role="search">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search products..." maxlength="100" aria-label="Search products">
    </form>

    <div class="nav-actions">
        <button id="themeToggle" class="theme-toggle" type="button"
                aria-label="Toggle dark mode" title="Toggle theme">
            🌙
        </button>
        @auth
            <div class="nav-user">
                <button type="button">👤 <span class="name">{{ \Illuminate\Support\Str::limit(auth()->user()->name, 14) }}</span></button>
                <div class="dropdown">
                    <a href="{{ route('account.profile') }}">My Profile</a>
                    <a href="{{ route('account.orders') }}">My Orders</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Log out</button></form>
                </div>
            </div>
        @else
            <a href="{{ route('login') }}" class="login-btn">Login</a>
        @endauth
        <a href="{{ route('cart.index') }}" class="cart-btn">🛒 Cart <span class="cart-count">{{ $cartCount }}</span></a>
        <button class="nav-toggle" type="button" aria-label="Menu">☰</button>
    </div>
</nav>

@include('partials.flash')

<main>@yield('content')</main>

<footer class="footer" id="footer">
    <div class="footer-grid">
        <div>
            <a href="{{ route('home') }}" class="logo">Nexora <span>SHOP.</span></a>
            <p style="margin-top:14px">Discover the latest technology and electronics. Making shopping smarter, easier and better.</p>
        </div>
        <div>
            <h3>Shop</h3>
            <ul>
                <li><a href="{{ route('home') }}">Home</a></li>
                <li><a href="{{ route('products.index') }}">All Products</a></li>
                <li><a href="{{ route('cart.index') }}">Cart</a></li>
                <li><a href="{{ route('account.orders') }}">Track Orders</a></li>
            </ul>
        </div>
        <div>
            <h3>Categories</h3>
            <ul>
                @forelse($navCategories as $c)
                    <li><a href="{{ route('products.index', ['category' => $c->id]) }}">{{ $c->name }}</a></li>
                @empty
                    <li>Coming soon</li>
                @endforelse
            </ul>
        </div>
        <div>
            <h3>Account</h3>
            <ul>
                @auth
                    <li><a href="{{ route('account.profile') }}">My Profile</a></li>
                    <li><a href="{{ route('account.orders') }}">My Orders</a></li>
                @else
                    <li><a href="{{ route('login') }}">Login</a></li>
                    <li><a href="{{ route('register') }}">Register</a></li>
                @endauth
            </ul>
        </div>
    </div>
    <div class="footer-bottom">© {{ date('Y') }} {{ config('shop.name') }}. All rights reserved.</div>
</footer>

<div id="toasts"></div>
<script>window.SHOP_CITIES = @json(config('shop.cities'));</script>
<script src="{{ asset('js/shop.js') }}?v={{ @filemtime(public_path('js/shop.js')) }}"></script>
@stack('scripts')
</body>
</html>
