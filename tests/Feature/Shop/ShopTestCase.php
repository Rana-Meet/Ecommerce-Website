<?php

namespace Tests\Feature\Shop;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

abstract class ShopTestCase extends TestCase
{
    use RefreshDatabase;

    protected function product(array $o = []): Product
    {
        return Product::create($o + [
            'name' => 'Test Phone '.uniqid(),
            'description' => 'A phone',
            'price' => 1000,
            'discount_price' => null,
            'stock' => 5,
            'image' => '',
            'is_active' => true,
        ]);
    }

    protected function customer(array $o = []): User
    {
        return User::create($o + [
            'name' => 'Cust',
            'email' => uniqid().'@example.com',
            'password' => Hash::make('Password1'),
            'is_active' => true,
        ]);
    }

    protected function admin(): Admin
    {
        return Admin::create([
            'name' => 'Boss', 'email' => 'admin@example.com',
            'password' => Hash::make('Admin@12345'), 'is_active' => true,
        ]);
    }

    protected function checkoutData(array $o = []): array
    {
        return $o + [
            'full_name' => 'Rana Meet', 'email' => 'rana@example.com', 'phone' => '9876543210',
            'address_line' => '12 MG Road', 'state' => 'Gujarat', 'city' => 'Ahmedabad',
            'postal_code' => '380001', 'payment_method' => 'cod',
        ];
    }
}
