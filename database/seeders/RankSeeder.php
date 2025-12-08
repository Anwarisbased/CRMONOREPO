<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Rank;

class RankSeeder extends Seeder
{
    public function run(): void
    {
        $ranks = [
            [
                'name' => 'Member',
                'key' => 'member',
                'points_required' => 0,
                'point_multiplier' => 1.0,
                'description' => 'Welcome to the club.',
            ],
            [
                'name' => 'Bronze',
                'key' => 'bronze',
                'points_required' => 1000,
                'point_multiplier' => 1.1,
                'description' => 'You are getting serious.',
            ],
            [
                'name' => 'Silver',
                'key' => 'silver',
                'points_required' => 2500,
                'point_multiplier' => 1.25,
                'description' => 'A true connoisseur.',
            ],
            [
                'name' => 'Gold',
                'key' => 'gold',
                'points_required' => 5000,
                'point_multiplier' => 1.5,
                'description' => 'Legendary status.',
            ],
        ];

        foreach ($ranks as $rank) {
            Rank::updateOrCreate(['key' => $rank['key']], $rank);
        }
    }
}
