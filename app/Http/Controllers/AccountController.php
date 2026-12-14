<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckoutException;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function profile(Request $request)
    {
        $user = $request->user();

        return view('account.profile', [
            'user' => $user,
            'address' => $user->addresses()->where('is_default', true)->latest('id')->first(),
            'ordersCount' => $user->orders()->count(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'regex:/^(\+91[\-\s]?)?[6-9][0-9]{9}$/'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', Rule::in(config('shop.states'))],
            'city' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'regex:/^[1-9][0-9]{5}$/'],
        ], [
            'phone.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'postal_code.regex' => 'Enter a valid 6-digit PIN code.',
        ]);

        $user->update(['name' => $data['name'], 'phone' => $data['phone'] ?? null]);

        if (! empty($data['address_line']) && ! empty($data['city']) && ! empty($data['state']) && ! empty($data['postal_code'])) {
            $address = $user->addresses()->firstOrNew(['is_default' => true]);
            $address->fill([
                'full_name' => $data['name'],
                'phone' => $data['phone'] ?? $user->phone ?? '',
                'address_line' => $data['address_line'],
                'city' => $data['city'],
                'state' => $data['state'],
                'postal_code' => $data['postal_code'],
                'is_default' => true,
            ])->save();
        }

        return back()->with('success', 'Profile updated.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
        ]);

        $request->user()->update(['password' => Hash::make($request->password)]);

        return back()->with('success', 'Password changed.');
    }

    // ------------------------------------------------------------------ orders

    public function orders(Request $request)
    {
        $orders = $request->user()->orders()->withCount('items')->latest()->paginate(10);

        return view('account.orders', compact('orders'));
    }

    public function showOrder(Order $order)
    {
        $this->authorize('view', $order);

        return view('account.order', ['order' => $order->load('items.product', 'payment')]);
    }

    public function cancelOrder(Order $order, OrderService $orders)
    {
        $this->authorize('cancel', $order);

        try {
            $orders->cancel($order);
        } catch (CheckoutException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = 'Order '.$order->order_number.' was cancelled.';
        if ($order->fresh()->payment_status === 'refund_pending') {
            $message .= ' Your payment will be refunded to the original payment method.';
        }

        return back()->with('success', $message);
    }
}
