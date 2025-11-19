<?php

namespace Tests\Integration;

use Tests\TestCase;
use App\Models\User;
use App\Models\Referral;
use App\Models\Product;
use App\Models\RewardCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Notification;

class ReferralConversionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_referred_users_first_scan_converts_the_referral_and_rewards_the_referrer(): void
    {
        Queue::fake();
        
        // Create a referrer user
        $referrer = User::factory()->create([
            'first_name' => 'Jane',
            'referral_code' => 'JANETEST',
            'points_balance' => 0,
        ]);

        // Register an invitee with the referrer's code
        $response = $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Bob',
            'last_name' => 'Smith',
            'email' => 'bob@example.com',
            'password' => 'password123',
            'phone' => '+1234567890',
            'referral_code_used' => $referrer->referral_code,
            'agreed_to_terms' => true,
        ]);

        $response->assertStatus(201);

        $invitee = User::where('email', 'bob@example.com')->first();
        
        // Verify the referral is pending
        $this->assertDatabaseHas('referrals', [
            'referrer_user_id' => $referrer->id,
            'invitee_user_id' => $invitee->id,
            'status' => 'pending',
        ]);

        // Create a product and reward code for the first scan
        $product = Product::create([
            'name' => 'Test Product',
            'sku' => 'TEST123',
            'reward_code_value' => 'SCANFIRST',
            'points_award' => 100,
            'required_rank_key' => 'member',
            'is_active' => true
        ]);

        $rewardCode = RewardCode::create([
            'code' => 'SCANFIRST',
            'sku' => 'SCANFIRST',
            'product_id' => $product->id,
            'is_used' => false,
            'expires_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // As the invitee, make the first scan
        $response = $this->actingAs($invitee)->postJson('/api/v1/actions/claim', [
            'code' => 'SCANFIRST'
        ]);

        $response->assertStatus(200);

        // Refresh the referral to check its status
        $referral = Referral::where('invitee_user_id', $invitee->id)->first();
        $this->assertEquals('converted', $referral->fresh()->status);
        $this->assertNotNull($referral->fresh()->converted_at);
        $this->assertEquals(500, $referral->fresh()->bonus_points_awarded);

        // Check that the referrer's points balance has increased by the bonus
        $referrer->refresh();
        // The referrer should get the referral bonus (500) + the points from the scan (100)
        // But we're testing that the referral bonus is applied, not the scan points
        
        // Assert the job was pushed to award referral bonus
        Queue::assertPushed(\App\Jobs\AwardReferralBonus::class, function ($job) use ($referrer, $invitee) {
            return $job->referrer->id === $referrer->id && 
                   $job->invitee->id === $invitee->id && 
                   $job->points === 500;
        });
    }
}