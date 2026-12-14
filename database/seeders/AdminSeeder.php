<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Creates the first admin. Credentials come from .env (ADMIN_EMAIL / ADMIN_PASSWORD)
     * and the password is stored hashed. CHANGE THE DEFAULT PASSWORD.
     * Re-running the seeder never overwrites an existing admin's password.
     */
    public function run()
    {
        $email = strtolower(env('ADMIN_EMAIL', 'admin@gmail.com'));

        Admin::firstOrCreate(
            ['email' => $email],
            [
                'name' => env('ADMIN_NAME', 'Store Admin'),
                'is_active' => true,
                'password' => Hash::make(env('ADMIN_PASSWORD', 'Admin@12345')),
            ]
        );
    }
}
