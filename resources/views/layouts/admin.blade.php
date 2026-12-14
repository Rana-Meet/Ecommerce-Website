<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Admin') | {{ config('shop.name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/shop.css') }}?v={{ @filemtime(public_path('css/shop.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ @filemtime(public_path('css/admin.css')) }}">
</head>
<body class="admin">
<div class="admin-shell">
    <aside class="sidebar">
        <a href="{{ route('admin.dashboard') }}" class="logo" style="padding:4px 12px 18px">MEET'S <span>ADMIN</span></a>
        <div class="tag">Manage</div>
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">📊 Dashboard</a>
        <a href="{{ route('admin.products.index') }}" class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}">📦 Products</a>
        <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">🗂️ Categories</a>
        <a href="{{ route('admin.orders.index') }}" class="{{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">🧾 Orders</a>
        <a href="{{ route('admin.customers.index') }}" class="{{ request()->routeIs('admin.customers.*') ? 'active' : '' }}">👥 Customers</a>
        <div class="grow"></div>
        <a href="{{ route('home') }}" target="_blank" rel="noopener">🌐 View store</a>
        <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="lnk" type="submit">🚪 Logout ({{ \Illuminate\Support\Str::limit(auth('admin')->user()->name, 12) }})</button></form>
    </aside>
    <div class="admin-main">
        @include('partials.flash')
        @yield('content')
    </div>
</div>
<div id="toasts"></div>
<script>document.querySelectorAll('.alert .x').forEach(function(b){b.onclick=function(){b.parentNode.remove()}});</script>
@stack('scripts')
</body>
</html>
