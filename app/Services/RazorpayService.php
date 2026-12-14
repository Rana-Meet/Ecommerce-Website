<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;

/**
 * Thin client for Razorpay's official REST API (Orders + Payments) and the
 * official signature check. No card data ever touches this server: the customer
 * pays inside Razorpay Checkout.
 */
class RazorpayService
{
    protected const API = 'https://api.razorpay.com/v1';

    public function keyId(): ?string
    {
        return config('services.razorpay.key_id') ?: null;
    }

    protected function secret(): ?string
    {
        return config('services.razorpay.key_secret') ?: null;
    }

    public function configured(): bool
    {
        return $this->keyId() && $this->secret();
    }

    protected function client()
    {
        return Http::withBasicAuth((string) $this->keyId(), (string) $this->secret())
            ->acceptJson()
            ->timeout(20);
    }

    /** Create a Razorpay order for our order. Amount is calculated from OUR database total. */
    public function createOrder(Order $order): array
    {
        $response = $this->client()->asJson()->post(self::API.'/orders', [
            'amount' => (int) round($order->total * 100),   // paise
            'currency' => config('shop.currency_code'),
            'receipt' => $order->order_number,
            'payment_capture' => 1,
            'notes' => ['order_number' => $order->order_number],
        ]);

        $response->throw();

        return $response->json();
    }

    /** Official verification: HMAC_SHA256(order_id|payment_id, key_secret) must equal the signature. */
    public function verifySignature(string $razorpayOrderId, string $razorpayPaymentId, string $signature): bool
    {
        if (! $this->secret() || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $razorpayOrderId.'|'.$razorpayPaymentId, $this->secret());

        return hash_equals($expected, $signature);
    }

    /** Ask Razorpay for the real payment record (status, amount, order). */
    public function fetchPayment(string $razorpayPaymentId): array
    {
        $response = $this->client()->get(self::API.'/payments/'.urlencode($razorpayPaymentId));
        $response->throw();

        return $response->json();
    }
}
