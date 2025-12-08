<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin User
        User::updateOrCreate(
            ['email' => 'admin@cannarewards.com'],
            [
                'name' => 'Admin User',
                'first_name' => 'Admin',
                'last_name' => 'User',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'is_admin' => true,
                'current_rank_key' => 'gold',
                'points_balance' => 10000,
                'lifetime_points' => 10000,
            ]
        );

        // Regular Test User
        User::updateOrCreate(
            ['email' => 'test@cannarewards.com'],
            [
                'name' => 'Test User',
                'first_name' => 'Test',
                'last_name' => 'User',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'is_admin' => false,
                'current_rank_key' => 'member',
                'points_balance' => 500,
                'lifetime_points' => 500,
            ]
        );
    }
}
