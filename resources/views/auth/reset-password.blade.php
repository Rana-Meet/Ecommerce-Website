@extends('layouts.shop')
@section('title', 'Reset password | '.config('shop.name'))
@section('content')
<div class="auth-wrap"><div class="auth-card glass">
    <h1>Reset password</h1><p class="sub">Choose a new password for your account.</p>
    <form method="POST" action="{{ route('password.update') }}" data-once>@csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="{{ old('email', $request->email) }}" required></div>
        <div class="field"><label for="password">New password</label><input type="password" id="password" name="password" required autocomplete="new-password"></div>
        <div class="field"><label for="password_confirmation">Confirm password</label><input type="password" id="password_confirmation" name="password_confirmation" required></div>
        <button class="btn btn-primary btn-block" type="submit">Reset password</button>
    </form>
</div></div>
@endsection
