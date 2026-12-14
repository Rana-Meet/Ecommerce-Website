<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}"><meta name="robots" content="noindex,nofollow"><title>Admin Login | {{ config('shop.name') }}</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/shop.css') }}"><link rel="stylesheet" href="{{ asset('css/admin.css') }}"></head>
<body class="admin"><div class="login-bg"><div class="auth-card glass">
    <a href="{{ route('home') }}" class="logo">MEET'S <span>ADMIN</span></a>
    <h1 class="mt-2">Admin sign in</h1><p class="sub">Authorised staff only.</p>
    <div style="margin:0">@include('partials.flash')</div>
    <form method="POST" action="{{ route('admin.login.submit') }}" data-once>@csrf
        <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus></div>
        <div class="field"><label for="password">Password</label><input type="password" id="password" name="password" required></div>
        <label class="check mb-2"><input type="checkbox" name="remember"> Remember me</label>
        <button class="btn btn-primary btn-block" type="submit">Sign in</button>
    </form>
</div></div></body></html>
