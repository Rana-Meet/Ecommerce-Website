@extends('layouts.shop')
@section('title', 'Login | '.config('shop.name'))
@section('content')
<div class="auth-wrap"><div class="auth-card glass">
    <h1>Welcome back</h1><p class="sub">Log in to checkout faster and track your orders.</p>
    <form method="POST" action="{{ route('login') }}" data-once>@csrf
        <div class="field @error('email') has-error @enderror"><label for="email">Email</label><input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
        <div class="field"><label for="password">Password</label><input type="password" id="password" name="password" required autocomplete="current-password"></div>
        <div class="flex between items-center mb-2"><label class="check"><input type="checkbox" name="remember"> Remember me</label>
            <a href="{{ route('password.request') }}" class="muted" style="font-size:13px">Forgot password?</a></div>
        <button class="btn btn-primary btn-block" type="submit">Log in</button>
    </form>
    <p class="auth-foot">New here? <a href="{{ route('register') }}">Create an account</a></p>
</div></div>
@endsection
