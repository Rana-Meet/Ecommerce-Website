@extends('layouts.shop')
@section('title', 'Register | '.config('shop.name'))
@section('content')
<div class="auth-wrap"><div class="auth-card glass">
    <h1>Create account</h1><p class="sub">Join to order, track and manage your purchases.</p>
    <form method="POST" action="{{ route('register') }}" data-once>@csrf
        <div class="field"><label for="name">Full name</label><input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus maxlength="255"></div>
        <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="username"></div>
        <div class="field"><label for="phone">Mobile number (optional)</label><input type="tel" id="phone" name="phone" value="{{ old('phone') }}" placeholder="10-digit mobile"></div>
        <div class="field"><label for="password">Password</label><input type="password" id="password" name="password" required autocomplete="new-password"><div class="hint">At least 8 characters with letters and numbers.</div></div>
        <div class="field"><label for="password_confirmation">Confirm password</label><input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
        <button class="btn btn-primary btn-block" type="submit">Register</button>
    </form>
    <p class="auth-foot">Already registered? <a href="{{ route('login') }}">Log in</a></p>
</div></div>
@endsection
