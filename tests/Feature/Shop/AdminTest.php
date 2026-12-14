<?php

namespace Tests\Feature\Shop;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class AdminTest extends ShopTestCase
{
    public function test_admin_area_requires_admin_login_and_customers_cannot_enter()
    {
        foreach (['/admin/dashboard', '/admin/products', '/admin/categories', '/admin/orders', '/admin/customers', '/admin/products/create'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
        $this->post('/admin/logout')->assertRedirect('/admin/login');

        $this->actingAs($this->customer())->get('/admin/dashboard')->assertRedirect('/admin/login');   // a logged-in customer is NOT an admin
    }

    public function test_admin_login_with_hashed_password_and_logout()
    {
        $admin = $this->admin();
        $this->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest('admin');
        $this->post('/admin/login', ['email' => 'admin@gmail.com', 'password' => '123456'])->assertSessionHasErrors('email'); // old hard-coded login is gone

        $this->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'Admin@12345'])->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertNotEquals('Admin@12345', $admin->fresh()->password);
        $this->get('/admin/dashboard')->assertOk()->assertSee('Dashboard');

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest('admin');
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
    }

    public function test_disabled_admin_cannot_login()
    {
        $a = $this->admin();
        $a->update(['is_active' => false]);
        $this->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'Admin@12345'])->assertSessionHasErrors('email');
    }

    public function test_seeders_create_admin_and_categories()
    {
        $this->seed();
        $this->assertDatabaseHas('admins', ['email' => 'admin@gmail.com']);
        $this->assertEquals(6, Category::count());
        $this->seed(); // idempotent
        $this->assertEquals(6, Category::count());
        $this->post('/admin/login', ['email' => 'admin@gmail.com', 'password' => 'Admin@12345'])->assertRedirect('/admin/dashboard');
    }

    public function test_dashboard_statistics()
    {
        $this->actingAs($this->admin(), 'admin');
        $p = $this->product(['stock' => 2]);
        $u = $this->customer();
        Order::create(['order_number' => 'T1', 'user_id' => $u->id, 'total' => 500, 'payment_mode' => 'cod', 'status' => 'delivered', 'payment_status' => 'paid']);
        Order::create(['order_number' => 'T2', 'user_id' => $u->id, 'total' => 300, 'payment_mode' => 'cod', 'status' => 'pending', 'payment_status' => 'pending']);
        $this->get('/admin/dashboard')->assertOk()->assertViewHas('stats', function ($s) {
            return $s['products'] === 1 && $s['customers'] === 1 && $s['orders'] === 2 && $s['revenue'] == 500
                && $s['pending'] === 1 && $s['delivered'] === 1 && $s['low_stock'] === 1;
        });
    }

    public function test_category_crud()
    {
        $this->actingAs($this->admin(), 'admin');
        $this->get('/admin/categories/create')->assertOk();
        $this->post('/admin/categories', ['name' => 'Cameras', 'icon' => '📷', 'is_active' => 1])->assertRedirect('/admin/categories');
        $c = Category::first();
        $this->assertEquals('cameras', $c->slug);
        $this->post('/admin/categories', ['name' => 'Cameras'])->assertSessionHasErrors('name');           // unique
        $this->get('/admin/categories')->assertOk()->assertSee('Cameras');
        $this->get('/admin/categories/'.$c->id.'/edit')->assertOk();
        $this->put('/admin/categories/'.$c->id, ['name' => 'Digital Cameras'])->assertRedirect('/admin/categories');
        $this->assertEquals('Digital Cameras', $c->fresh()->name);
        $this->assertFalse($c->fresh()->is_active);                                                        // unchecked box

        $p = $this->product(['category_id' => $c->id]);
        $this->delete('/admin/categories/'.$c->id)->assertRedirect('/admin/categories');
        $this->assertNull($p->fresh()->category_id);
        $this->assertEquals(0, Category::count());
    }

    public function test_product_crud_with_image_uploads()
    {
        Storage::fake('public');
        $this->actingAs($this->admin(), 'admin');
        $cat = Category::create(['name' => 'Mobiles', 'slug' => 'mobiles', 'is_active' => true]);

        $this->get('/admin/products/create')->assertOk();
        $this->post('/admin/products', [
            'name' => 'Super Phone', 'description' => 'Great', 'price' => 20000, 'discount_price' => 18000, 'stock' => 7,
            'category_id' => $cat->id, 'is_featured' => 1, 'is_active' => 1,
            'image' => UploadedFile::fake()->image('phone.jpg', 600, 600),
            'images' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.webp')],
        ])->assertRedirect('/admin/products');

        $p = Product::first();
        $this->assertEquals(18000, $p->final_price);
        $this->assertTrue($p->is_featured);
        $this->assertFalse($p->is_trending);
        Storage::disk('public')->assertExists($p->image);
        $this->assertEquals(2, $p->images()->count());
        $this->get('/admin/products')->assertOk()->assertSee('Super Phone');

        // update + replace image + remove a gallery image
        $old = $p->image; $gid = $p->images()->first()->id;
        $this->put('/admin/products/'.$p->id, [
            'name' => 'Super Phone 2', 'description' => 'Better', 'price' => 21000, 'stock' => 3, 'is_active' => 1,
            'image' => UploadedFile::fake()->image('new.png'), 'remove_images' => [$gid],
        ])->assertRedirect('/admin/products');
        $p->refresh();
        $this->assertEquals('Super Phone 2', $p->name);
        $this->assertNull($p->discount_price);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($p->image);
        $this->assertEquals(1, $p->images()->count());
        $this->get('/admin/products/'.$p->id.'/edit')->assertOk();

        $this->delete('/admin/products/'.$p->id)->assertRedirect('/admin/products');
        $this->assertEquals(0, Product::count());
        Storage::disk('public')->assertMissing($p->image);
    }

    public function test_product_validation_rejects_bad_files_and_prices()
    {
        Storage::fake('public');
        $this->actingAs($this->admin(), 'admin');
        $base = ['name' => 'X', 'description' => 'd', 'price' => 100, 'stock' => 1];

        $this->post('/admin/products', $base + ['image' => UploadedFile::fake()->create('evil.php', 10, 'application/x-php')])->assertSessionHasErrors('image');
        $this->post('/admin/products', $base + ['image' => UploadedFile::fake()->create('big.jpg', 5000, 'image/jpeg')])->assertSessionHasErrors('image');
        $this->post('/admin/products', $base + ['image' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')])->assertSessionHasErrors('image');
        $this->post('/admin/products', ['name' => '', 'price' => -5, 'stock' => -1] )->assertSessionHasErrors(['name', 'description', 'price', 'stock']);
        $this->post('/admin/products', $base + ['discount_price' => 500])->assertSessionHasErrors('discount_price');   // discount must be < price
        $this->assertEquals(0, Product::count());
    }

    public function test_admin_order_management_status_flow_search_and_filters()
    {
        $u = $this->customer(['name' => 'Priya Shah']);
        $p = $this->product(['stock' => 5]);
        Cart::create(['user_id' => $u->id, 'product_id' => $p->id, 'quantity' => 2]);
        $admin = $this->admin();
        $this->actingAs($u)->post('/checkout', $this->checkoutData(['full_name' => 'Priya Shah']));
        $order = Order::first();
        $this->actingAs($admin, 'admin');

        $this->get('/admin/orders')->assertOk()->assertSee($order->order_number);
        $this->get('/admin/orders?q=Priya')->assertSee($order->order_number);
        $this->get('/admin/orders?q=nobody')->assertDontSee($order->order_number);
        $this->get('/admin/orders?status=pending')->assertSee($order->order_number);
        $this->get('/admin/orders?status=shipped')->assertDontSee($order->order_number);
        $this->get('/admin/orders?from='.now()->format('Y-m-d').'&to='.now()->format('Y-m-d'))->assertSee($order->order_number);
        $this->get('/admin/orders/'.$order->id)->assertOk()->assertSee('Priya Shah')->assertSee($p->name)->assertSee('Cash on Delivery');

        // invalid jump pending -> delivered is refused
        $this->patch('/admin/orders/'.$order->id.'/status', ['status' => 'delivered'])->assertSessionHas('error');
        $this->assertEquals('pending', $order->fresh()->status);

        foreach (['confirmed', 'processing', 'shipped', 'delivered'] as $s) {
            $this->patch('/admin/orders/'.$order->id.'/status', ['status' => $s])->assertSessionHas('success');
            $this->assertEquals($s, $order->fresh()->status);
        }
        $this->assertEquals('paid', $order->fresh()->payment_status);        // COD collected on delivery
        $this->assertNotNull($order->fresh()->delivered_at);
        $this->patch('/admin/orders/'.$order->id.'/status', ['status' => 'cancelled'])->assertSessionHas('error');   // delivered orders can't be cancelled
        $this->assertEquals(3, $p->fresh()->stock);
    }

    public function test_admin_cancel_restores_stock()
    {
        $u = $this->customer();
        $p = $this->product(['stock' => 5]);
        Cart::create(['user_id' => $u->id, 'product_id' => $p->id, 'quantity' => 3]);
        $this->actingAs($u)->post('/checkout', $this->checkoutData());
        $order = Order::first();
        $this->assertEquals(2, $p->fresh()->stock);

        $this->actingAs($this->admin(), 'admin')->post('/admin/orders/'.$order->id.'/cancel')->assertSessionHas('success');
        $this->assertEquals('cancelled', $order->fresh()->status);
        $this->assertEquals(5, $p->fresh()->stock);
    }

    public function test_admin_customer_management()
    {
        $this->actingAs($this->admin(), 'admin');
        $c = $this->customer(['name' => 'Zed Customer']);
        $this->get('/admin/customers')->assertOk()->assertSee('Zed Customer');
        $this->get('/admin/customers?q=zed')->assertSee('Zed Customer');
        $this->get('/admin/customers/'.$c->id)->assertOk()->assertSee('Zed Customer');
        $this->patch('/admin/customers/'.$c->id.'/toggle')->assertSessionHas('success');
        $this->assertFalse($c->fresh()->is_active);
        $this->patch('/admin/customers/'.$c->id.'/toggle');
        $this->assertTrue($c->fresh()->is_active);
    }

    public function test_legacy_orders_without_items_still_render()
    {
        $u = $this->customer();
        $o = Order::create(['order_number' => 'ORD-000001', 'user_id' => $u->id, 'total' => 45000, 'payment_mode' => 'COD']);
        $this->actingAs($u)->get('/account/orders/'.$o->id)->assertOk()->assertSee('Cash on Delivery');
        $this->actingAs($this->admin(), 'admin')->get('/admin/orders/'.$o->id)->assertOk()->assertSee('Legacy order');
    }
}
