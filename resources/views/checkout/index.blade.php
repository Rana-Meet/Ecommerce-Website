@extends('layouts.shop')
@section('title', 'Checkout | '.config('shop.name'))

@section('content')
<div class="page-head"><h1>Checkout</h1></div>

<form method="POST" action="{{ route('checkout.store') }}" class="cart-layout" data-once>
    @csrf
    <div>
        <div class="card mb-2">
            <h3 class="mb-2">Delivery details</h3>
            <div class="grid-2">
                <div class="field @error('full_name') has-error @enderror"><label for="full_name">Full name</label>
                    <input type="text" id="full_name" name="full_name" value="{{ old('full_name', optional($address)->full_name ?? $user->name) }}" required maxlength="120">
                    @error('full_name')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field @error('phone') has-error @enderror"><label for="phone">Phone number</label>
                    <input type="tel" id="phone" name="phone" value="{{ old('phone', optional($address)->phone ?? $user->phone) }}" required placeholder="10-digit mobile">
                    @error('phone')<div class="error">{{ $message }}</div>@enderror</div>
            </div>
            <div class="field @error('email') has-error @enderror"><label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required>
                @error('email')<div class="error">{{ $message }}</div>@enderror</div>
            <div class="field @error('address_line') has-error @enderror"><label for="address_line">Complete address</label>
                <input type="text" id="address_line" name="address_line" value="{{ old('address_line', optional($address)->address_line) }}" required maxlength="255" placeholder="House no., street, area, landmark">
                @error('address_line')<div class="error">{{ $message }}</div>@enderror</div>
            <div class="grid-3">
                <div class="field @error('state') has-error @enderror"><label for="state">State</label>
                    <select id="state" name="state" required><option value="">Select state</option>
                        @foreach(config('shop.states') as $s)<option value="{{ $s }}" {{ old('state', optional($address)->state) === $s ? 'selected' : '' }}>{{ $s }}</option>@endforeach</select>
                    @error('state')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field @error('city') has-error @enderror"><label for="city">City</label>
                    <input type="text" id="city" name="city" list="cityList" value="{{ old('city', optional($address)->city) }}" required maxlength="100" autocomplete="off">
                    <datalist id="cityList"></datalist>
                    @error('city')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field @error('postal_code') has-error @enderror"><label for="postal_code">PIN code</label>
                    <input type="text" id="postal_code" name="postal_code" value="{{ old('postal_code', optional($address)->postal_code) }}" required inputmode="numeric" maxlength="6" placeholder="380001">
                    @error('postal_code')<div class="error">{{ $message }}</div>@enderror</div>
            </div>
            <div class="field"><label for="notes">Delivery notes (optional)</label><textarea id="notes" name="notes" maxlength="500" style="min-height:70px">{{ old('notes') }}</textarea></div>
        </div>

        <div class="card">
            <h3 class="mb-2">Payment method</h3>
            <label class="pay-option"><input type="radio" name="payment_method" value="cod" {{ old('payment_method', 'cod') === 'cod' ? 'checked' : '' }}>
                <div><b>💵 Cash on Delivery</b><small>Pay in cash when your order arrives.</small></div></label>
            <label class="pay-option {{ $razorpayEnabled ? '' : 'disabled' }}"><input type="radio" name="payment_method" value="razorpay" {{ $razorpayEnabled ? '' : 'disabled' }} {{ old('payment_method') === 'razorpay' ? 'checked' : '' }}>
                <div><b>💳 Online payment (UPI / Cards / Netbanking)</b>
                    <small>{{ $razorpayEnabled ? 'Secure payment by Razorpay. Card details never reach our server.' : 'Not available right now (Razorpay keys are not configured).' }}</small></div></label>
            @error('payment_method')<div class="error-text">{{ $message }}</div>@enderror
        </div>
    </div>

    <aside class="card summary">
        <h3>Your order</h3>
        @foreach($lines as $l)
            <div class="sum-row"><span>{{ \Illuminate\Support\Str::limit($l->product->name, 26) }} × {{ $l->quantity }}</span><span>₹{{ number_format($l->line_total, 2) }}</span></div>
        @endforeach
        <hr style="border:0;border-top:1px solid var(--line);margin:10px 0">
        <div class="sum-row"><span>Subtotal</span><span>₹{{ number_format($totals['subtotal'], 2) }}</span></div>
        <div class="sum-row"><span>Discount</span><span class="save">− ₹{{ number_format($totals['discount'], 2) }}</span></div>
        <div class="sum-row"><span>Shipping</span><span>@if($totals['shipping'] > 0)₹{{ number_format($totals['shipping'], 2) }}@else<span class="save">FREE</span>@endif</span></div>
        <div class="sum-row total"><span>Total</span><span>₹{{ number_format($totals['total'], 2) }}</span></div>
        <button type="submit" class="btn btn-primary btn-block mt-2">Confirm order →</button>
        <a href="{{ route('cart.index') }}" class="btn btn-ghost btn-block mt-1">← Back to cart</a>
        <p class="muted mt-1" style="font-size:12px;text-align:center">Prices and stock are re-checked on the server when you confirm.</p>
    </aside>
</form>
@endsection
