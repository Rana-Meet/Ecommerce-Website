<?php

namespace Tests\Feature\Shop;

use App\Models\Category;
use App\Models\Cart;

class StorefrontTest extends ShopTestCase
{
    public function test_home_catalogue_and_product_pages_render_from_database()
    {
        $cat = Category::create(['name' => 'Mobiles', 'slug' => 'mobiles', 'icon' => '📱', 'is_active' => true]);
        $p = $this->product(['name' => 'Nova Phone', 'category_id' => $cat->id, 'price' => 2000, 'discount_price' => 1500, 'is_featured' => true, 'is_trending' => true]);
        $this->product(['name' => 'Hidden One', 'is_active' => false]);

        $this->get('/')->assertOk()->assertSee('Nova Phone')->assertSee('Mobiles')->assertSee('25% OFF')->assertDontSee('Hidden One');
        $this->get('/products')->assertOk()->assertSee('Nova Phone')->assertDontSee('Hidden One');
        $this->get('/products?q=nova')->assertOk()->assertSee('Nova Phone');
        $this->get('/products?q=zzzz')->assertOk()->assertSee('No products found');
        $this->get('/products?category='.$cat->id.'&sort=price_asc')->assertOk()->assertSee('Nova Phone');
        $this->get('/products/'.$p->id)->assertOk()->assertSee('Nova Phone')->assertSee('₹1,500.00');
    }

    public function test_inactive_product_page_is_404_and_cannot_be_added()
    {
        $p = $this->product(['is_active' => false]);
        $this->get('/products/'.$p->id)->assertNotFound();
        $this->postJson('/cart/add/'.$p->id)->assertOk()->assertJson(['ok' => false]);
    }

    public function test_sort_by_price_uses_discounted_price()
    {
        $this->product(['name' => 'AAA Expensive', 'price' => 5000]);
        $this->product(['name' => 'BBB Cheap Deal', 'price' => 9000, 'discount_price' => 100]);
        $html = $this->get('/products?sort=price_asc')->getContent();
        $this->assertLessThan(strpos($html, 'AAA Expensive'), strpos($html, 'BBB Cheap Deal'));
    }

    public function test_guest_cart_add_update_remove_and_stock_limit()
    {
        $p = $this->product(['stock' => 3, 'price' => 100]);

        $this->postJson('/cart/add/'.$p->id)->assertJson(['ok' => true, 'count' => 1]);
        $this->postJson('/cart/add/'.$p->id, ['quantity' => 5])->assertJson(['ok' => false, 'quantity' => 3, 'count' => 3]); // capped at stock
        $this->patchJson('/cart/'.$p->id, ['quantity' => 2])->assertJson(['ok' => true, 'count' => 2]);
        $this->patchJson('/cart/'.$p->id, ['quantity' => 9])->assertJson(['ok' => false, 'quantity' => 3]);
        $this->get('/cart')->assertOk()->assertSee($p->name);
        $this->deleteJson('/cart/'.$p->id)->assertJson(['count' => 0]);
        $this->get('/cart')->assertSee('Your cart is empty');
    }

    public function test_out_of_stock_product_cannot_be_added()
    {
        $p = $this->product(['stock' => 0]);
        $this->postJson('/cart/add/'.$p->id)->assertJson(['ok' => false]);
    }

    public function test_cart_totals_discount_and_shipping()
    {
        $a = $this->product(['price' => 400, 'discount_price' => 300]);   // pays 300
        $this->postJson('/cart/add/'.$a->id, ['quantity' => 2]);           // subtotal 800, pay 600 -> shipping 79
        $r = $this->getJson('/cart')->assertOk();
        $res = $this->postJson('/cart/add/'.$a->id, ['quantity' => 0 + 1])->json();
        $t = $res['totals'];                                               // 3 items: subtotal 1200, pay 900 (<1000) -> ship 79
        $this->assertEquals(1200, $t['subtotal']);
        $this->assertEquals(300, $t['discount']);
        $this->assertEquals(79, $t['shipping']);
        $this->assertEquals(979, $t['total']);

        $b = $this->product(['price' => 500]);
        $t = $this->postJson('/cart/add/'.$b->id)->json('totals');         // pay 1400 -> free shipping
        $this->assertEquals(0, $t['shipping']);
        $this->assertEquals(1400, $t['total']);
    }

    public function test_guest_cart_is_merged_into_database_cart_on_login()
    {
        $p = $this->product(['stock' => 9]);
        $u = $this->customer(['email' => 'merge@example.com']);
        Cart::create(['user_id' => $u->id, 'product_id' => $p->id, 'quantity' => 2]);

        $this->postJson('/cart/add/'.$p->id, ['quantity' => 3]); // guest session cart: 3

        $this->post('/login', ['email' => 'merge@example.com', 'password' => 'Password1'])->assertRedirect('/');
        $this->assertEquals(5, Cart::where('user_id', $u->id)->where('product_id', $p->id)->value('quantity'));
        $this->assertNull(session('cart'));
    }
}
