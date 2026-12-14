@extends('layouts.shop')
@section('title', 'My Profile | '.config('shop.name'))
@section('content')
<div class="page-head"><h1>My Account</h1></div>
<div class="account-layout">
    @include('account._nav')
    <div>
        <form method="POST" action="{{ route('account.profile.update') }}" class="card mb-2" data-once>@csrf @method('PUT')
            <h3 class="mb-2">Profile & default address</h3>
            <div class="grid-2">
                <div class="field"><label>Name</label><input type="text" name="name" value="{{ old('name', $user->name) }}" required></div>
                <div class="field"><label>Email</label><input type="email" value="{{ $user->email }}" disabled></div>
            </div>
            <div class="field"><label>Phone</label><input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="10-digit mobile"></div>
            <div class="field"><label>Address</label><input type="text" name="address_line" value="{{ old('address_line', optional($address)->address_line) }}"></div>
            <div class="grid-3">
                <div class="field"><label>State</label><select name="state" id="state"><option value="">Select</option>
                    @foreach(config('shop.states') as $s)<option {{ old('state', optional($address)->state) === $s ? 'selected' : '' }}>{{ $s }}</option>@endforeach</select></div>
                <div class="field"><label>City</label><input type="text" name="city" list="cityList" value="{{ old('city', optional($address)->city) }}"><datalist id="cityList"></datalist></div>
                <div class="field"><label>PIN code</label><input type="text" name="postal_code" maxlength="6" value="{{ old('postal_code', optional($address)->postal_code) }}"></div>
            </div>
            <button class="btn btn-primary" type="submit">Save changes</button>
        </form>

        <form method="POST" action="{{ route('account.password.update') }}" class="card" data-once>@csrf @method('PUT')
            <h3 class="mb-2">Change password</h3>
            <div class="field"><label>Current password</label><input type="password" name="current_password" required autocomplete="current-password"></div>
            <div class="grid-2">
                <div class="field"><label>New password</label><input type="password" name="password" required autocomplete="new-password"></div>
                <div class="field"><label>Confirm new password</label><input type="password" name="password_confirmation" required></div>
            </div>
            <button class="btn btn-ghost" type="submit">Update password</button>
        </form>
    </div>
</div>
@endsection
