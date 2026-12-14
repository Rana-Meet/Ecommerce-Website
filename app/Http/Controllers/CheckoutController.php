<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckoutException;
use App\Models\Order;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\RazorpayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    /** @var CartService */
    protected $cart;
    /** @var OrderService */
    protected $orders;
    /** @var RazorpayService */
    protected $razorpay;

    public function __construct(CartService $cart, OrderService $orders, RazorpayService $razorpay)
    {
        $this->cart = $cart;
        $this->orders = $orders;
        $this->razorpay = $razorpay;
    }

    public function show(Request $request)
    {
        $this->cart->prune();
        $lines = $this->cart->lines();

        if ($lines->isEmpty()) {
            return redirect()->route('cart.index')->with('warning', 'Your cart is empty.');
        }

        if ($lines->contains(function ($l) { return ! $l->is_available; })) {
            return redirect()->route('cart.index')->with('error', 'Some items are out of stock or exceed the available quantity. Please update your cart.');
        }

        $user = $request->user();
        $address = $user->addresses()->where('is_default', true)->latest('id')->first();

        return view('checkout.index', [
            'lines' => $lines,
            'totals' => $this->cart->totals($lines),
            'address' => $address,
            'user' => $user,
            'razorpayEnabled' => $this->razorpay->configured(),
        ]);
    }

    public function store(Request $request)
    {
        $methods = [Order::METHOD_COD];
        if ($this->razorpay->configured()) {
            $methods[] = Order::METHOD_RAZORPAY;
        }

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'regex:/^(\+91[\-\s]?)?[6-9][0-9]{9}$/'],
            'address_line' => ['required', 'string', 'max:255'],
            'state' => ['required', Rule::in(config('shop.states'))],
            'city' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'regex:/^[1-9][0-9]{5}$/'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', Rule::in($methods)],
        ], [
            'phone.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'postal_code.regex' => 'Enter a valid 6-digit PIN code.',
            'payment_method.in' => 'Please choose an available payment method.',
        ]);

        try {
            $order = $this->orders->placeFromCart($request->user(), $data);
        } catch (CheckoutException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        if ($order->payment_mode === Order::METHOD_COD) {
            return redirect()->route('checkout.success', $order)->with('success', 'Order placed successfully!');
        }

        // Online payment: create the Razorpay order, then show the payment page
        try {
            $this->createRazorpayOrder($order);
        } catch (\Throwable $e) {
            Log::error('Razorpay order creation failed', ['order' => $order->order_number, 'error' => $e->getMessage()]);
            $this->orders->cancel($order);

            return redirect()->route('checkout.show')->with('error', 'We could not start the online payment right now. Your order was not placed. Please try again or choose Cash on Delivery.');
        }

        return redirect()->route('checkout.pay', $order);
    }

    /** (Re)open the Razorpay payment window for an unpaid online order. */
    public function pay(Request $request, Order $order)
    {
        $this->authorize('pay', $order);

        if ($order->payment_status === 'paid') {
            return redirect()->route('checkout.success', $order);
        }

        if (! $order->awaitsPayment()) {
            return redirect()->route('account.orders.show', $order)->with('error', 'This order is no longer waiting for payment.');
        }

        $payment = $order->payments()->where('provider', 'razorpay')->latest('id')->first();

        if (! $payment || ! $payment->razorpay_order_id) {
            try {
                $this->createRazorpayOrder($order);
                $payment = $order->payments()->where('provider', 'razorpay')->latest('id')->first();
            } catch (\Throwable $e) {
                Log::error('Razorpay order creation failed', ['order' => $order->order_number, 'error' => $e->getMessage()]);

                return redirect()->route('account.orders.show', $order)->with('error', 'Online payment is unavailable right now. Please try again shortly.');
            }
        }

        return view('checkout.pay', [
            'order' => $order->load('items'),
            'payment' => $payment,
            'razorpayKey' => $this->razorpay->keyId(),
            'amountPaise' => (int) round($order->total * 100),
        ]);
    }

    /** Razorpay Checkout success callback. The ONLY place an online order becomes "paid". */
    public function verify(Request $request)
    {
        $data = $request->validate([
            'order' => ['required', 'integer'],
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
        ]);

        $order = Order::findOrFail($data['order']);
        $this->authorize('pay', $order);

        $payment = $order->payments()->where('provider', 'razorpay')->latest('id')->first();

        // 1. The Razorpay order must be the one WE created for THIS order
        if (! $payment || $payment->razorpay_order_id !== $data['razorpay_order_id']) {
            abort(422, 'Payment does not match this order.');
        }

        // 2. Signature check (server side, with our secret)
        if (! $this->razorpay->verifySignature($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature'])) {
            $this->orders->markPaymentFailed($order, 'Signature verification failed');
            Log::warning('Razorpay signature mismatch', ['order' => $order->order_number]);

            return redirect()->route('account.orders.show', $order)->with('error', 'We could not verify your payment, so the order was not marked as paid. If money was deducted it will be refunded; please contact support.');
        }

        // 3. Payment status + amount straight from Razorpay
        try {
            $remote = $this->razorpay->fetchPayment($data['razorpay_payment_id']);
        } catch (\Throwable $e) {
            Log::error('Razorpay payment fetch failed', ['order' => $order->order_number, 'error' => $e->getMessage()]);

            return redirect()->route('account.orders.show', $order)->with('warning', 'Your payment is being confirmed. Please check this page again in a minute; do not pay twice.');
        }

        $okStatus = in_array($remote['status'] ?? '', ['captured', 'authorized'], true);
        $okAmount = (int) ($remote['amount'] ?? -1) === (int) round($order->total * 100);
        $okOrder = ($remote['order_id'] ?? null) === $data['razorpay_order_id'];

        if (! $okStatus || ! $okAmount || ! $okOrder) {
            $this->orders->markPaymentFailed($order, 'Payment not captured / amount mismatch');

            return redirect()->route('account.orders.show', $order)->with('error', 'The payment was not completed. You can retry the payment below.');
        }

        try {
            $this->orders->markPaid($order, $data['razorpay_order_id'], $data['razorpay_payment_id']);
        } catch (CheckoutException $e) {
            return redirect()->route('account.orders.show', $order)->with('error', $e->getMessage());
        }

        return redirect()->route('checkout.success', $order)->with('success', 'Payment received. Thank you!');
    }

    /** Razorpay Checkout "payment.failed" callback (informational; the order stays retryable). */
    public function failed(Request $request)
    {
        $data = $request->validate([
            'order' => ['required', 'integer'],
            'reason' => ['nullable', 'string', 'max:250'],
        ]);

        $order = Order::findOrFail($data['order']);
        $this->authorize('pay', $order);

        $this->orders->markPaymentFailed($order, $data['reason'] ?? 'Payment failed');

        return response()->json(['ok' => true, 'redirect' => route('account.orders.show', $order)]);
    }

    public function success(Order $order)
    {
        $this->authorize('view', $order);

        return view('checkout.success', ['order' => $order->load('items')]);
    }

    protected function createRazorpayOrder(Order $order): void
    {
        $remote = $this->razorpay->createOrder($order);

        $payment = $order->payments()->where('provider', 'razorpay')->latest('id')->first();
        $payment->update(['razorpay_order_id' => $remote['id'], 'status' => 'created']);
    }
}
