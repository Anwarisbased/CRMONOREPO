<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\RewardItem;
use App\Models\ProductCategory;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $merch = ProductCategory::where('slug', 'merch')->first();
        $flower = ProductCategory::where('slug', 'flower')->first();

        $products = [
            [
                'name' => 'Branded T-Shirt',
                'sku' => 'TSHIRT-001',
                'description' => 'A comfortable cotton t-shirt.',
                'points_cost' => 2500,
                'points_award' => 0, // Rewards don't give points
                'category_id' => $merch?->id,
                'is_active' => true,
            ],
            [
                'name' => 'Premium Grinder',
                'sku' => 'GRINDER-001',
                'description' => 'Aluminum 4-piece grinder.',
                'points_cost' => 5000,
                'points_award' => 0,
                'category_id' => $merch?->id,
                'is_active' => true,
            ],
            [
                'name' => 'Blue Dream (3.5g)',
                'sku' => 'FL-BD-35',
                'description' => 'Classic sativa strain.',
                'points_cost' => 0, // Cannot buy with points
                'points_award' => 350, // Earn points by scanning
                'category_id' => $flower?->id,
                'is_active' => true,
            ],
        ];

        foreach ($products as $product) {
            RewardItem::updateOrCreate(['sku' => $product['sku']], $product);
        }
    }
}
