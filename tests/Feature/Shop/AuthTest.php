<?php

namespace Tests\Feature\Shop;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthTest extends ShopTestCase
{
    public function test_auth_pages_render()
    {
        foreach (['/login', '/register', '/forgot-password', '/admin/login'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_customer_registration_hashes_password_and_logs_in()
    {
        $this->post('/register', [
            'name' => 'New Customer', 'email' => 'NEW@Example.com', 'phone' => '9876543210',
            'password' => 'Secret123', 'password_confirmation' => 'Secret123',
        ])->assertRedirect('/');

        $u = User::where('email', 'new@example.com')->first();
        $this->assertNotNull($u);
        $this->assertTrue(Hash::check('Secret123', $u->password));
        $this->assertNotEquals('Secret123', $u->password);
        $this->assertAuthenticatedAs($u);
    }

    public function test_weak_password_and_duplicate_email_rejected()
    {
        $this->customer(['email' => 'dup@example.com']);
        $this->post('/register', ['name' => 'X', 'email' => 'dup@example.com', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_login_logout_and_wrong_password()
    {
        $u = $this->customer(['email' => 'a@example.com']);
        $this->post('/login', ['email' => 'a@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => 'a@example.com', 'password' => 'Password1'])->assertRedirect('/');
        $this->assertAuthenticatedAs($u);
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_deactivated_customer_cannot_login_and_is_kicked_out()
    {
        $u = $this->customer(['email' => 'off@example.com', 'is_active' => false]);
        $this->post('/login', ['email' => 'off@example.com', 'password' => 'Password1'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $active = $this->customer();
        $this->actingAs($active)->get('/account')->assertOk();
        $active->update(['is_active' => false]);
        $this->actingAs($active->fresh())->get('/account')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_password_reset_link_is_sent()
    {
        \Illuminate\Support\Facades\Notification::fake();
        $u = $this->customer(['email' => 'reset@example.com']);
        $this->post('/forgot-password', ['email' => 'reset@example.com'])->assertSessionHas('status');
        \Illuminate\Support\Facades\Notification::assertSentTo($u, \Illuminate\Auth\Notifications\ResetPassword::class);
    }

    public function test_profile_update_and_password_change()
    {
        $u = $this->customer();
        $this->actingAs($u)->put('/account', ['name' => 'Renamed', 'phone' => '9876543210', 'address_line' => '1 Road', 'state' => 'Gujarat', 'city' => 'Surat', 'postal_code' => '395001'])->assertSessionHasNoErrors();
        $this->assertEquals('Renamed', $u->fresh()->name);
        $this->assertDatabaseHas('addresses', ['user_id' => $u->id, 'city' => 'Surat']);

        $this->put('/account/password', ['current_password' => 'bad', 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123'])->assertSessionHasErrors('current_password');
        $this->put('/account/password', ['current_password' => 'Password1', 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('NewPass123', $u->fresh()->password));
    }

    public function test_checkout_and_account_require_login()
    {
        $this->get('/checkout')->assertRedirect('/login');
        $this->get('/account/orders')->assertRedirect('/login');
    }
}
