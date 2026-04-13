<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'name' => 'Broadcast Laptop',
                'description' => 'High-performance laptop for campaign operations.',
                'price' => 1499.99,
                'stock' => 10,
                'is_active' => true,
            ],
            [
                'name' => 'Field Microphone Kit',
                'description' => 'Portable microphone kit for interviews and reporting.',
                'price' => 249.50,
                'stock' => 25,
                'is_active' => true,
            ],
            [
                'name' => 'Studio Lighting Pack',
                'description' => 'Compact lighting setup for indoor video production.',
                'price' => 599.00,
                'stock' => 8,
                'is_active' => true,
            ],
        ];

        foreach ($products as $product) {
            Product::query()->updateOrCreate(
                ['name' => $product['name']],
                $product,
            );
        }
    }
}
