<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        Product::firstOrCreate(
            ['slug' => '5-litre-water-can'],
            [
                'name' => '5-Litre Water Can',
                'size_litres' => 5,
                'description' => 'Clean, refreshing drinking water in a handy 5-litre can. Ideal for small families, tea, and daily kitchen use.',
                'price' => 50,
                'image_path' => 'assets/images/products/can-5.png',
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        Product::firstOrCreate(
            ['slug' => '19-litre-water-can'],
            [
                'name' => '19-Litre Water Can',
                'size_litres' => 19,
                'description' => 'Our most popular family-size drinking water can. Great value for homes, offices, and shops.',
                'price' => 100,
                'image_path' => 'assets/images/products/can-19.png',
                'is_active' => true,
                'sort_order' => 2,
            ]
        );
    }
}
