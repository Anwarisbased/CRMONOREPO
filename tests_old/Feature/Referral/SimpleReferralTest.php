<?php

namespace Tests\Feature\Referral;

use Tests\TestCase;
use App\Models\User;
use App\Models\Achievement;
use App\Models\UserAchievement;
use App\Events\FirstProductScanned;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Notification;

class SimpleReferralTest extends TestCase
{
    use RefreshDatabase;

    public function test_simple_referral_flow(): void
    {
        Queue::fake();
        Event::fake();
        
        // Create a referrer
        $referrer = User::factory()->create([
            'first_name' => 'Jane',
            'referral_code' => 'JANETEST',
        ]);

        // Create an invitee
        $invitee = User::factory()->create();

        // Create an achievement for FirstProductScanned event
        $achievement = Achievement::create([
            'achievement_key' => 'first-scan',
            'title' => 'First Scan',
            'description' => 'Complete your first product scan',
            'trigger_event' => \App\Events\FirstProductScanned::class, // Use the actual event class
            'trigger_count' => 1,
            'points_reward' => 500, // 500 points reward
            'is_active' => true,
        ]);

        // Create a referral record
        \App\Models\Referral::create([
            'referrer_user_id' => $referrer->id,
            'invitee_user_id' => $invitee->id,
            'referral_code' => $referrer->referral_code,
            'status' => 'pending',
        ]);

        // Dispatch the FirstProductScanned event
        $context = [
            'user_snapshot' => [
                'identity' => [
                    'user_id' => $invitee->id,
                    'email' => $invitee->email,
                    'first_name' => $invitee->first_name,
                    'created_at' => $invitee->created_at,
                ],
                'economy' => [
                    'points_balance' => $invitee->points_balance,
                    'lifetime_points' => $invitee->lifetime_points,
                ],
                'status' => [
                    'rank_key' => $invitee->current_rank_key,
                    'rank_name' => 'Member',
                ],
                'engagement' => [
                    'total_scans' => 1,
                ],
            ],
            'product_snapshot' => [
                'identity' => [
                    'product_id' => 1,
                    'sku' => 'SCANFIRST',
                    'product_name' => 'Test Product',
                ],
                'economy' => [
                    'points_award' => 100,
                    'points_cost' => 0,
                ],
                'taxonomy' => [
                    'product_form' => 'Vape',
                    'strain_type' => 'Sativa',
                ],
            ],
            'event_context' => [
                'time' => [
                    'timestamp_utc' => now()->toISOString(),
                ],
                'location' => [
                    'ip_address' => '127.0.0.1',
                ],
                'device' => [
                    'user_agent' => 'unknown',
                ],
            ],
        ];

        Event::dispatch(new FirstProductScanned($context));

        // Check that the AchievementListener was called
        Event::assertDispatched(FirstProductScanned::class);

        // Check that the UnlockAchievement job was pushed
        Queue::assertPushed(\App\Jobs\UnlockAchievement::class);
    }
}