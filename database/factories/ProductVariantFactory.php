<?php

namespace Database\Factories;

use App\Models\RewardItem;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductVariantFactory extends Factory
{
    protected $model = ProductVariant::class;

    public function definition(): array
    {
        return [
            'product_id' => RewardItem::factory(),
            'sku' => $this->faker->unique()->bothify('SKU-####-????'),
            'size' => $this->faker->randomElement(['S', 'M', 'L', 'XL']),
            'color' => $this->faker->colorName,
            'material' => $this->faker->word,
            'stock_quantity' => $this->faker->numberBetween(0, 100),
            'points_cost' => $this->faker->numberBetween(100, 1000),
            'is_active' => true,
        ];
    }
}
