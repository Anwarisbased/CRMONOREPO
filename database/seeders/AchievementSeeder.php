<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Achievement;

class AchievementSeeder extends Seeder
{
    public function run(): void
    {
        $achievements = [
            [
                'achievement_key' => 'first_scan',
                'title' => 'First Steps',
                'description' => 'Scan your first product.',
                'points_reward' => 100,
                'trigger_event' => 'first_product_scanned',
                'trigger_count' => 1,
                'rarity' => 'common',
            ],
            [
                'achievement_key' => 'scan_master_5',
                'title' => 'Scan Master',
                'description' => 'Scan 5 products.',
                'points_reward' => 500,
                'trigger_event' => 'standard_product_scanned',
                'trigger_count' => 5,
                'rarity' => 'uncommon',
            ],
        ];

        foreach ($achievements as $achievement) {
            Achievement::updateOrCreate(
                ['achievement_key' => $achievement['achievement_key']], 
                $achievement
            );
        }
    }
}
