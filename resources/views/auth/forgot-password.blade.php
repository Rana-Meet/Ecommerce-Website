@extends('layouts.shop')
@section('title', 'Forgot password | '.config('shop.name'))
@section('content')
<div class="auth-wrap"><div class="auth-card glass">
    <h1>Forgot password?</h1><p class="sub">Enter your email and we will send you a reset link.</p>
    <form method="POST" action="{{ route('password.email') }}" data-once>@csrf
        <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus></div>
        <button class="btn btn-primary btn-block" type="submit">Email reset link</button>
    </form>
    <p class="auth-foot"><a href="{{ route('login') }}">← Back to login</a></p>
</div></div>
@endsection
