<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /** The five categories that were hard-coded on the old homepage, plus Accessories. */
    public function run()
    {
        $categories = [
            ['Mobiles', '📱'],
            ['Laptops', '💻'],
            ['Televisions', '📺'],
            ['Air Conditioners', '❄️'],
            ['Smart Watches', '⌚'],
            ['Accessories', '🎧'],
        ];

        foreach ($categories as [$name, $icon]) {
            Category::firstOrCreate(
                ['name' => $name],
                ['slug' => Category::uniqueSlug($name), 'icon' => $icon, 'is_active' => true]
            );
        }
    }
}
