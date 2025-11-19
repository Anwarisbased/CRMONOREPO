<?php

namespace Database\Factories;

use App\Models\RewardCode;
use Illuminate\Database\Eloquent\Factories\Factory;

class RewardCodeFactory extends Factory
{
    protected $model = RewardCode::class;

    public function definition(): array
    {
        return [
            'code' => $this->faker->unique()->ean13(),
            'sku' => $this->faker->unique()->ean8(),
            'batch_id' => $this->faker->numberBetween(1, 100),
            'is_used' => false,
            'user_id' => null,
            'product_id' => null,
        ];
    }
}