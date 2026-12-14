<?php

namespace App\Services;

use App\Exceptions\CheckoutException;
use App\Models\Address;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    /** @var CartService */
    protected $cart;

    public function __construct(CartService $cart)
    {
        $this->cart = $cart;
    }

    /**
     * Turn the customer's cart into an order inside ONE database transaction.
     * Prices, discounts, shipping and totals are recalculated from the database;
     * nothing price-related is accepted from the browser.
     *
     * Stock is reserved (decremented) atomically here. For online payments it is
     * released again if the payment fails/expires or the order is cancelled.
     *
     * @param  array  $data  validated: full_name, email, phone, address_line, city, state, postal_code, notes?, payment_method
     */
    public function placeFromCart(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            $raw = $this->cart->raw();
            if (! $raw) {
                throw new CheckoutException('Your cart is empty.');
            }

            // Lock the product rows so concurrent checkouts cannot oversell
            $products = Product::whereIn('id', array_keys($raw))->lockForUpdate()->get()->keyBy('id');
            $lines = $this->cart->buildLines($raw, $products);

            if ($lines->count() !== count($raw)) {
                throw new CheckoutException('Some items in your cart are no longer available. Please review your cart.');
            }

            foreach ($lines as $line) {
                if ($line->quantity > (int) config('shop.max_qty_per_item')) {
                    throw new CheckoutException('You can buy at most '.config('shop.max_qty_per_item').' units of '.$line->product->name.'.');
                }
                if (! $line->is_available) {
                    throw new CheckoutException($line->product->name.' only has '.$line->available.' unit(s) left in stock.');
                }
            }

            $totals = $this->cart->totals($lines);
            $isOnline = $data['payment_method'] === Order::METHOD_RAZORPAY;

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user->id,
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount'],
                'shipping_amount' => $totals['shipping'],
                'total' => $totals['total'],
                'payment_mode' => $data['payment_method'],
                'status' => 'pending',
                'payment_status' => 'pending',
                'customer_name' => $data['full_name'],
                'customer_email' => $data['email'],
                'customer_phone' => $data['phone'],
                'shipping_address' => $data['address_line'],
                'city' => $data['city'],
                'state' => $data['state'],
                'postal_code' => $data['postal_code'],
                'notes' => $data['notes'] ?? null,
                'stock_deducted' => true,
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line->product->id,
                    'product_name' => $line->product->name,
                    'product_image' => $line->product->image ?: null,
                    'mrp' => $line->mrp,
                    'unit_price' => $line->unit_price,
                    'quantity' => $line->quantity,
                    'line_total' => $line->line_total,
                ]);

                // Conditional decrement = safe even without row locks
                $affected = Product::where('id', $line->product->id)
                    ->where('stock', '>=', $line->quantity)
                    ->update([
                        'stock' => DB::raw('stock - '.(int) $line->quantity),
                        'sold_count' => DB::raw('sold_count + '.(int) $line->quantity),
                    ]);

                if ($affected !== 1) {
                    throw new CheckoutException($line->product->name.' just went out of stock. Please review your cart.');
                }
            }

            Payment::create([
                'order_id' => $order->id,
                'provider' => $data['payment_method'],
                'amount' => $order->total,
                'currency' => config('shop.currency_code'),
                'status' => 'created',
            ]);

            // Remember the address for next time
            $address = Address::firstOrNew(['user_id' => $user->id, 'is_default' => true]);
            $address->fill([
                'full_name' => $data['full_name'],
                'phone' => $data['phone'],
                'address_line' => $data['address_line'],
                'city' => $data['city'],
                'state' => $data['state'],
                'postal_code' => $data['postal_code'],
                'is_default' => true,
            ])->save();

            if (! $user->phone) {
                $user->forceFill(['phone' => $data['phone']])->save();
            }

            // COD does not need to wait for anything else; online orders keep the cart until paid
            if (! $isOnline) {
                $this->cart->clear();
            }

            return $order->load('items', 'payment');
        });
    }

    /** Payment verified by the server: the ONLY place that marks an online order as paid. */
    public function markPaid(Order $order, string $razorpayOrderId, string $razorpayPaymentId): Order
    {
        return DB::transaction(function () use ($order, $razorpayOrderId, $razorpayPaymentId) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->payment_status === 'paid') {
                return $order; // idempotent: a repeated callback changes nothing
            }

            if ($order->status === 'cancelled') {
                throw new CheckoutException('This order was cancelled before the payment completed. Please contact support for a refund.');
            }

            $payment = Payment::where('order_id', $order->id)->where('provider', 'razorpay')->latest('id')->firstOrFail();
            $payment->update([
                'status' => 'paid',
                'razorpay_order_id' => $razorpayOrderId,
                'razorpay_payment_id' => $razorpayPaymentId,
                'failure_reason' => null,
                'paid_at' => now(),
            ]);

            $order->update(['payment_status' => 'paid', 'status' => 'confirmed']);

            $this->cart->clear();

            return $order;
        });
    }

    public function markPaymentFailed(Order $order, ?string $reason = null): void
    {
        DB::transaction(function () use ($order, $reason) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->payment_status === 'paid' || $order->status === 'cancelled') {
                return; // never downgrade a paid / cancelled order
            }

            $order->update(['payment_status' => 'failed']);
            $payment = Payment::where('order_id', $order->id)->where('provider', 'razorpay')->latest('id')->first();
            if ($payment) {
                $payment->update(['status' => 'failed', 'failure_reason' => $reason ? Str::limit($reason, 250, '') : null]);
            }
        });
    }

    /**
     * Cancel an order and put the stock back (only once).
     * A paid online order becomes "refund_pending" so nobody forgets to refund it.
     */
    public function cancel(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $order = Order::with('items')->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status === 'cancelled') {
                return $order;
            }

            if (! $order->isCancellable()) {
                throw new CheckoutException('This order can no longer be cancelled because it is already '.$order->status.'.');
            }

            if ($order->stock_deducted) {
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        Product::where('id', $item->product_id)->update([
                            'stock' => DB::raw('stock + '.(int) $item->quantity),
                            'sold_count' => DB::raw('CASE WHEN sold_count >= '.(int) $item->quantity.' THEN sold_count - '.(int) $item->quantity.' ELSE 0 END'),
                        ]);
                    }
                }
            }

            $paymentStatus = $order->payment_status === 'paid' ? 'refund_pending' : 'cancelled';

            $order->update([
                'status' => 'cancelled',
                'payment_status' => $paymentStatus,
                'stock_deducted' => false,
                'cancelled_at' => now(),
            ]);

            return $order;
        });
    }

    /** Admin status change with transition rules. */
    public function changeStatus(Order $order, string $newStatus): Order
    {
        if ($newStatus === 'cancelled') {
            return $this->cancel($order);
        }

        return DB::transaction(function () use ($order, $newStatus) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $order->canTransitionTo($newStatus)) {
                throw new CheckoutException('An order that is "'.$order->status.'" cannot be changed to "'.$newStatus.'".');
            }

            if ($order->isOnline() && $order->payment_status !== 'paid' && $newStatus !== 'cancelled') {
                throw new CheckoutException('Online-payment orders can only move forward after the payment has been verified.');
            }

            $attributes = ['status' => $newStatus];

            if ($newStatus === 'delivered') {
                $attributes['delivered_at'] = now();

                // Cash on Delivery is collected at the door
                if (! $order->isOnline() && $order->payment_status !== 'paid') {
                    $attributes['payment_status'] = 'paid';
                    Payment::where('order_id', $order->id)->update(['status' => 'paid', 'paid_at' => now()]);
                }
            }

            $order->update($attributes);

            return $order;
        });
    }

    /** Cancel unpaid online orders that were abandoned, releasing their stock. */
    public function releaseStaleUnpaidOrders(int $minutes): int
    {
        $orders = Order::where('payment_mode', Order::METHOD_RAZORPAY)
            ->where('status', 'pending')
            ->whereIn('payment_status', ['pending', 'failed'])
            ->where('created_at', '<', now()->subMinutes($minutes))
            ->get();

        $count = 0;
        foreach ($orders as $order) {
            try {
                $this->cancel($order);
                $count++;
            } catch (CheckoutException $e) {
                // skip
            }
        }

        return $count;
    }

    protected function generateOrderNumber(): string
    {
        do {
            $number = 'MS-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
