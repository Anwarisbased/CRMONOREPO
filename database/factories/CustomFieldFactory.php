<?php

namespace Database\Factories;

use App\Models\CustomField;
use Illuminate\Database\Eloquent\Factories\Factory;

class CustomFieldFactory extends Factory
{
    protected $model = CustomField::class;

    public function definition(): array
    {
        return [
            'key' => $this->faker->word,
            'label' => $this->faker->sentence,
            'type' => $this->faker->randomElement(['text', 'number', 'select', 'checkbox']),
            'options' => null,
        ];
    }
}