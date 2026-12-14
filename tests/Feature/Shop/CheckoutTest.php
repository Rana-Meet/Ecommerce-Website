<?php

namespace Tests\Feature\Shop;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Support\Facades\Http;

class CheckoutTest extends ShopTestCase
{
    protected function fillCart($user, Product $p, int $qty = 1)
    {
        Cart::create(['user_id' => $user->id, 'product_id' => $p->id, 'quantity' => $qty]);
    }

    public function test_cod_order_saves_everything_reduces_stock_and_clears_cart()
    {
        $u = $this->customer();
        $p = $this->product(['price' => 2000, 'discount_price' => 1500, 'stock' => 5]);
        $this->fillCart($u, $p, 2);

        $this->actingAs($u)->get('/checkout')->assertOk()->assertSee('Cash on Delivery');
        $res = $this->post('/checkout', $this->checkoutData());

        $order = Order::first();
        $res->assertRedirect('/checkout/success/'.$order->id);
        $this->assertEquals('pending', $order->status);
        $this->assertEquals('pending', $order->payment_status);
        $this->assertEquals('cod', $order->payment_mode);
        $this->assertEquals(4000, $order->subtotal);
        $this->assertEquals(1000, $order->discount_total);
        $this->assertEquals(0, $order->shipping_amount);
        $this->assertEquals(3000, $order->total);
        $this->assertMatchesRegularExpression('/^MS-\d{6}-[A-Z0-9]{5}$/', $order->order_number);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'product_id' => $p->id, 'quantity' => 2, 'unit_price' => 1500, 'line_total' => 3000]);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'provider' => 'cod']);
        $this->assertDatabaseHas('addresses', ['user_id' => $u->id, 'postal_code' => '380001']);
        $this->assertEquals(3, $p->fresh()->stock);
        $this->assertEquals(2, $p->fresh()->sold_count);
        $this->assertEquals(0, Cart::where('user_id', $u->id)->count());
        $this->get('/checkout/success/'.$order->id)->assertOk()->assertSee($order->order_number);
    }

    public function test_browser_cannot_tamper_with_prices()
    {
        $u = $this->customer();
        $p = $this->product(['price' => 500, 'stock' => 5]);
        $this->fillCart($u, $p, 1);

        $this->actingAs($u)->post('/checkout', $this->checkoutData(['total' => 1, 'price' => 1, 'subtotal' => 1, 'shipping' => 0, 'discount' => 999]));
        $o = Order::first();
        $this->assertEquals(579, $o->total);           // 500 + 79 shipping, calculated on the server
        $this->assertEquals(0, $o->discount_total);
    }

    public function test_cannot_buy_more_than_stock_and_stock_never_goes_negative()
    {
        $u = $this->customer();
        $p = $this->product(['stock' => 2]);
        $this->fillCart($u, $p, 2);
        $p->update(['stock' => 1]); // sold elsewhere meanwhile

        $this->actingAs($u)->post('/checkout', $this->checkoutData())->assertRedirect('/cart')->assertSessionHas('error');
        $this->assertEquals(0, Order::count());
        $this->assertEquals(1, $p->fresh()->stock);
    }

    public function test_inactive_product_in_cart_blocks_order()
    {
        $u = $this->customer();
        $p = $this->product();
        $this->fillCart($u, $p, 1);
        $p->update(['is_active' => false]);
        $this->actingAs($u)->post('/checkout', $this->checkoutData());
        $this->assertEquals(0, Order::count());
    }

    public function test_checkout_validation()
    {
        $u = $this->customer();
        $p = $this->product();
        $this->fillCart($u, $p);
        $this->actingAs($u)->post('/checkout', $this->checkoutData(['phone' => '123', 'postal_code' => 'abc', 'state' => 'Narnia', 'payment_method' => 'bitcoin']))
            ->assertSessionHasErrors(['phone', 'postal_code', 'state', 'payment_method']);
        $this->assertEquals(0, Order::count());
    }

    public function test_razorpay_not_offered_without_keys()
    {
        $u = $this->customer();
        $this->fillCart($u, $this->product());
        $this->actingAs($u)->post('/checkout', $this->checkoutData(['payment_method' => 'razorpay']))->assertSessionHasErrors('payment_method');
    }

    // ---------------------------------------------------------------- orders

    public function test_customer_can_only_see_and_cancel_their_own_orders_and_stock_is_restored()
    {
        $a = $this->customer();
        $b = $this->customer();
        $p = $this->product(['stock' => 5]);
        $this->fillCart($a, $p, 2);
        $this->actingAs($a)->post('/checkout', $this->checkoutData());
        $order = Order::first();
        $this->assertEquals(3, $p->fresh()->stock);

        $this->actingAs($b)->get('/account/orders/'.$order->id)->assertForbidden();
        $this->post('/account/orders/'.$order->id.'/cancel')->assertForbidden();
        $this->get('/account/orders/'.$order->id.'/invoice')->assertForbidden();
        $this->get('/checkout/success/'.$order->id)->assertForbidden();

        $this->actingAs($a)->get('/account/orders')->assertOk()->assertSee($order->order_number);
        $this->get('/account/orders/'.$order->id)->assertOk()->assertSee('Cancel order');
        $this->post('/account/orders/'.$order->id.'/cancel')->assertSessionHas('success');
        $this->assertEquals('cancelled', $order->fresh()->status);
        $this->assertEquals(5, $p->fresh()->stock);
        $this->assertEquals(0, $p->fresh()->sold_count);

        // cancelling twice must not restore stock twice
        $this->post('/account/orders/'.$order->id.'/cancel');
        $this->assertEquals(5, $p->fresh()->stock);
    }

    public function test_invoice_pdf_downloads_for_owner()
    {
        $u = $this->customer();
        $p = $this->product();
        $this->fillCart($u, $p);
        $this->actingAs($u)->post('/checkout', $this->checkoutData());
        $order = Order::first();
        $res = $this->get('/account/orders/'.$order->id.'/invoice')->assertOk();
        $this->assertStringContainsString('application/pdf', $res->headers->get('content-type'));
    }

    // -------------------------------------------------------------- razorpay

    protected function withRazorpay()
    {
        config(['services.razorpay.key_id' => 'rzp_test_abc', 'services.razorpay.key_secret' => 'topsecret']);
    }

    protected function sig($rzpOrder, $rzpPay, $secret = 'topsecret')
    {
        return hash_hmac('sha256', $rzpOrder.'|'.$rzpPay, $secret);
    }

    protected function startOnline($u, $p, $qty = 1)
    {
        $this->withRazorpay();
        Http::fake(['api.razorpay.com/v1/orders' => Http::response(['id' => 'order_RZP1', 'amount' => 0], 200)]);
        $this->fillCart($u, $p, $qty);
        $res = $this->actingAs($u)->post('/checkout', $this->checkoutData(['payment_method' => 'razorpay']));
        $order = Order::first();
        $res->assertRedirect('/checkout/pay/'.$order->id);

        return $order;
    }

    public function test_razorpay_order_is_created_with_server_calculated_amount()
    {
        $u = $this->customer();
        $p = $this->product(['price' => 2000, 'stock' => 3]);
        $order = $this->startOnline($u, $p, 1);

        Http::assertSent(function ($req) use ($order) {
            return $req->url() === 'https://api.razorpay.com/v1/orders'
                && $req['amount'] === (int) round($order->total * 100)
                && $req['currency'] === 'INR' && $req['receipt'] === $order->order_number;
        });
        $this->assertEquals('pending', $order->payment_status);          // NOT paid yet
        $this->assertEquals('order_RZP1', Payment::first()->razorpay_order_id);
        $this->assertEquals(2, $p->fresh()->stock);                       // reserved
        $this->get('/checkout/pay/'.$order->id)->assertOk()->assertSee('order_RZP1')->assertSee('rzp_test_abc')->assertDontSee('topsecret');
    }

    public function test_valid_signature_marks_order_paid_and_confirmed()
    {
        $u = $this->customer();
        $order = $this->startOnline($u, $this->product(['price' => 2000]));
        $total = (int) round($order->total * 100);

        Http::fake(['api.razorpay.com/v1/payments/pay_OK' => Http::response(['id' => 'pay_OK', 'status' => 'captured', 'amount' => $total, 'order_id' => 'order_RZP1'], 200)]);

        $this->post('/checkout/verify', ['order' => $order->id, 'razorpay_order_id' => 'order_RZP1', 'razorpay_payment_id' => 'pay_OK', 'razorpay_signature' => $this->sig('order_RZP1', 'pay_OK')])
            ->assertRedirect('/checkout/success/'.$order->id);

        $order->refresh();
        $this->assertEquals('paid', $order->payment_status);
        $this->assertEquals('confirmed', $order->status);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'paid', 'razorpay_payment_id' => 'pay_OK']);
        $this->assertEquals(0, Cart::where('user_id', $u->id)->count());
    }

    public function test_forged_signature_never_marks_order_paid()
    {
        $u = $this->customer();
        $order = $this->startOnline($u, $this->product());

        $this->post('/checkout/verify', ['order' => $order->id, 'razorpay_order_id' => 'order_RZP1', 'razorpay_payment_id' => 'pay_FAKE', 'razorpay_signature' => $this->sig('order_RZP1', 'pay_FAKE', 'wrong-secret')])
            ->assertRedirect('/account/orders/'.$order->id)->assertSessionHas('error');

        $order->refresh();
        $this->assertNotEquals('paid', $order->payment_status);
        $this->assertEquals('failed', $order->payment_status);
        $this->assertEquals('pending', $order->status);
    }

    public function test_signature_for_a_different_razorpay_order_is_rejected()
    {
        $u = $this->customer();
        $order = $this->startOnline($u, $this->product());
        $this->post('/checkout/verify', ['order' => $order->id, 'razorpay_order_id' => 'order_OTHER', 'razorpay_payment_id' => 'pay_1', 'razorpay_signature' => $this->sig('order_OTHER', 'pay_1')])->assertStatus(422);
        $this->assertNotEquals('paid', $order->fresh()->payment_status);
    }

    public function test_valid_signature_but_uncaptured_or_wrong_amount_is_not_paid()
    {
        $u = $this->customer();
        $order = $this->startOnline($u, $this->product(['price' => 2000]));

        Http::fake(['api.razorpay.com/v1/payments/pay_X' => Http::response(['id' => 'pay_X', 'status' => 'failed', 'amount' => 1, 'order_id' => 'order_RZP1'], 200)]);
        $this->post('/checkout/verify', ['order' => $order->id, 'razorpay_order_id' => 'order_RZP1', 'razorpay_payment_id' => 'pay_X', 'razorpay_signature' => $this->sig('order_RZP1', 'pay_X')])->assertSessionHas('error');
        $this->assertNotEquals('paid', $order->fresh()->payment_status);
    }

    public function test_other_customer_cannot_verify_or_pay_someone_elses_order()
    {
        $a = $this->customer();
        $b = $this->customer();
        $order = $this->startOnline($a, $this->product());
        $this->actingAs($b)->get('/checkout/pay/'.$order->id)->assertForbidden();
        $this->post('/checkout/verify', ['order' => $order->id, 'razorpay_order_id' => 'order_RZP1', 'razorpay_payment_id' => 'p', 'razorpay_signature' => 's'])->assertForbidden();
        $this->post('/checkout/failed', ['order' => $order->id])->assertForbidden();
    }

    public function test_failed_payment_is_recorded_and_can_be_retried_and_paid_order_is_not_downgraded()
    {
        $u = $this->customer();
        $order = $this->startOnline($u, $this->product());

        $this->postJson('/checkout/failed', ['order' => $order->id, 'reason' => 'Card declined'])->assertOk();
        $this->assertEquals('failed', $order->fresh()->payment_status);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'failed', 'failure_reason' => 'Card declined']);
        $this->get('/checkout/pay/'.$order->id)->assertOk();                       // retry possible
        $this->get('/account/orders/'.$order->id)->assertSee('Retry payment');

        $order->update(['payment_status' => 'paid', 'status' => 'confirmed']);
        $this->postJson('/checkout/failed', ['order' => $order->id]);
        $this->assertEquals('paid', $order->fresh()->payment_status);               // never downgraded
    }

    public function test_razorpay_api_outage_cancels_order_and_restores_stock()
    {
        $this->withRazorpay();
        Http::fake(['api.razorpay.com/*' => Http::response(['error' => 'x'], 500)]);
        $u = $this->customer();
        $p = $this->product(['stock' => 4]);
        $this->fillCart($u, $p, 1);
        $this->actingAs($u)->post('/checkout', $this->checkoutData(['payment_method' => 'razorpay']))->assertRedirect('/checkout')->assertSessionHas('error');
        $this->assertEquals('cancelled', Order::first()->status);
        $this->assertEquals(4, $p->fresh()->stock);
    }

    public function test_cancelling_a_paid_online_order_flags_refund_pending()
    {
        $u = $this->customer();
        $order = $this->startOnline($u, $this->product());
        $order->update(['payment_status' => 'paid', 'status' => 'confirmed']);
        $this->post('/account/orders/'.$order->id.'/cancel');
        $this->assertEquals('refund_pending', $order->fresh()->payment_status);
    }

    public function test_abandoned_online_orders_are_released_by_command()
    {
        $u = $this->customer();
        $p = $this->product(['stock' => 5]);
        $order = $this->startOnline($u, $p, 2);
        $this->assertEquals(3, $p->fresh()->stock);

        $this->artisan('orders:release-unpaid')->assertExitCode(0);
        $this->assertEquals('pending', $order->fresh()->status);                    // too recent

        $order->forceFill(['created_at' => now()->subHour()])->save();
        $this->artisan('orders:release-unpaid')->assertExitCode(0);
        $this->assertEquals('cancelled', $order->fresh()->status);
        $this->assertEquals(5, $p->fresh()->stock);
    }
}
