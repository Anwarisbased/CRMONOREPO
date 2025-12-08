<?php

namespace Database\Factories;

use App\Models\Referral;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Referral>
 */
class ReferralFactory extends Factory
{
    protected $model = Referral::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'referrer_user_id' => User::factory(),
            'invitee_user_id' => User::factory(),
            'referral_code' => fake()->unique()->regexify('[A-Z0-9]{8}'),
            'status' => 'pending',
            'converted_at' => null,
        ];
    }

    /**
     * Indicate that the referral has been converted.
     */
    public function converted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'converted',
            'converted_at' => now(),
        ]);
    }
}
