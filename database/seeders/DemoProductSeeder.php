<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * OPTIONAL sample catalogue so the storefront is not empty while you test.
 * Run:  php artisan db:seed --class=DemoProductSeeder
 * (Products have no photos: add real images from Admin -> Products -> Edit.)
 */
class DemoProductSeeder extends Seeder
{
    public function run()
    {
        $this->call(CategorySeeder::class);

        $items = [
            ['Mobiles', 'Nova X5 5G Smartphone', 'Fast 5G smartphone with a 6.7" AMOLED display, 50MP camera and all-day battery.', 24999, 21999, 25, true, true],
            ['Mobiles', 'Pulse Lite 4G', 'Light, fast and affordable everyday smartphone.', 10999, null, 40, false, true],
            ['Laptops', 'AeroBook 14 Ultra', '14" thin and light laptop, 16GB RAM, 512GB SSD, up to 12 hours of battery.', 62990, 57990, 12, true, false],
            ['Laptops', 'Titan G15 Gaming Laptop', '15.6" 144Hz display, dedicated graphics and RGB keyboard.', 84990, null, 6, true, true],
            ['Televisions', 'Vista 55" 4K Smart TV', '55-inch 4K UHD smart TV with HDR10 and built-in streaming apps.', 38990, 33990, 9, false, true],
            ['Air Conditioners', 'CoolWave 1.5 Ton Inverter AC', '5-star inverter split AC with fast cooling and anti-dust filter.', 41990, 37990, 7, true, false],
            ['Smart Watches', 'FitPulse Smart Watch 2', 'AMOLED display, heart-rate and SpO2 tracking, 7-day battery.', 4999, 3499, 60, false, true],
            ['Accessories', 'AirBeat Wireless Earbuds', 'Active noise cancellation, 30-hour battery with case.', 3999, 2799, 80, true, true],
            ['Accessories', 'VoltMax 20000mAh Power Bank', 'Fast-charging 20000mAh power bank with dual USB-C ports.', 2499, null, 3, false, false],
        ];

        foreach ($items as [$cat, $name, $desc, $price, $discount, $stock, $featured, $trending]) {
            Product::firstOrCreate(['name' => $name], [
                'category_id' => optional(Category::where('name', $cat)->first())->id,
                'description' => $desc,
                'price' => $price,
                'discount_price' => $discount,
                'stock' => $stock,
                'image' => '',
                'is_featured' => $featured,
                'is_trending' => $trending,
                'is_active' => true,
            ]);
        }
    }
}
