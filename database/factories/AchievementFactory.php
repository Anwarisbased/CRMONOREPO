<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Achievement;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Achievement>
 */
class AchievementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'achievement_key' => $this->faker->unique()->word . '-' . $this->faker->randomNumber(3),
            'title' => $this->faker->sentence(3),
            'description' => $this->faker->paragraph,
            'icon_url' => $this->faker->imageUrl(),
            'points_reward' => $this->faker->numberBetween(100, 1000),
            'trigger_event' => $this->faker->randomElement(['ProductScanned', 'UserRankChanged', 'ReferralConverted']),
            'trigger_count' => $this->faker->numberBetween(1, 10),
            'conditions' => null,
            'is_active' => true,
        ];
    }
}
