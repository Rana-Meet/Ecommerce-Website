<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\CheckoutException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', Rule::in(config('shop.order_statuses'))],
            'payment' => ['nullable', 'in:pending,paid,failed,refund_pending,refunded,cancelled'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $orders = Order::with('user')->withCount('items')
            ->search($request->query('q'))
            ->when($request->filled('status'), function ($q) use ($request) {
                $q->where('status', $request->query('status'));
            })
            ->when($request->filled('payment'), function ($q) use ($request) {
                $q->where('payment_status', $request->query('payment'));
            })
            ->when($request->filled('from'), function ($q) use ($request) {
                $q->whereDate('created_at', '>=', $request->query('from'));
            })
            ->when($request->filled('to'), function ($q) use ($request) {
                $q->whereDate('created_at', '<=', $request->query('to'));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', ['orders' => $orders, 'statuses' => config('shop.order_statuses')]);
    }

    public function show(Order $order)
    {
        return view('admin.orders.show', ['order' => $order->load('items.product', 'user', 'payments')]);
    }

    public function updateStatus(Request $request, Order $order, OrderService $orders)
    {
        $data = $request->validate(['status' => ['required', Rule::in(config('shop.order_statuses'))]]);

        try {
            $orders->changeStatus($order, $data['status']);
        } catch (CheckoutException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = 'Order status changed to '.ucfirst($data['status']).'.';
        if ($data['status'] === 'cancelled' && $order->fresh()->payment_status === 'refund_pending') {
            $message .= ' This order was already paid online: please refund it from your Razorpay dashboard.';
        }

        return back()->with('success', $message);
    }

    public function cancel(Order $order, OrderService $orders)
    {
        try {
            $orders->cancel($order);
        } catch (CheckoutException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = 'Order cancelled and stock restored.';
        if ($order->fresh()->payment_status === 'refund_pending') {
            $message .= ' This order was already paid online: please refund it from your Razorpay dashboard.';
        }

        return back()->with('success', $message);
    }

    /** After refunding in the Razorpay dashboard, the admin records it here. */
    public function markRefunded(Order $order)
    {
        abort_unless($order->payment_status === 'refund_pending', 422);

        $order->update(['payment_status' => 'refunded']);

        return back()->with('success', 'Payment marked as refunded.');
    }
}
