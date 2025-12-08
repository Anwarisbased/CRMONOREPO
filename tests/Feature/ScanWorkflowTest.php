<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\RewardItem;
use App\Models\Rank;
use App\Models\RewardCode;
use App\Models\Referral;
use App\Models\Order;
use App\Settings\GeneralSettings;
use App\Services\ReferralService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ScanWorkflowTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     * A comprehensive test for a new user's first scan, covering points,
     * welcome gift, and referral conversion in a single, synchronous flow.
     */
    public function a_users_first_scan_successfully_triggers_all_synchronous_critical_path_actions(): void
    {
        // ARRANGE: Set up the entire world for this one critical action.

        // 1. Create the Welcome Gift Product first, so we have an ID
        $welcomeProduct = RewardItem::factory()->create(['name' => 'Welcome Gift T-Shirt', 'points_cost' => 0]);

        // 2. Configure the application settings DIRECTLY in the database
        // This is more reliable than using the settings class in a test environment
        \DB::table('settings')->updateOrInsert(
            ['group' => 'general', 'name' => GeneralSettings::class],
            [
                'payload' => json_encode([
                    'frontendUrl' => 'http://localhost:3000',
                    'supportEmail' => 'support@test.com',
                    'welcomeRewardProductId' => $welcomeProduct->id,
                    'referralSignupGiftId' => null,
                    'referralBannerText' => '🎁 Earn More By Inviting Your Friends',
                    'pointsName' => 'Points',
                    'rankName' => 'Rank',
                    'welcomeHeaderText' => 'Welcome, {firstName}',
                    'scanButtonCta' => 'Scan Product',
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        // Clear the settings cache to ensure the new settings are loaded
        app('cache')->forget('spatie.laravel-settings.general');

        // 2. Create the Ranks
        Rank::factory()->create(['key' => 'member', 'name' => 'Member', 'points_required' => 0, 'point_multiplier' => 1.0]);
        Rank::factory()->create(['key' => 'bronze', 'name' => 'Bronze', 'points_required' => 1000, 'point_multiplier' => 1.2]);

        // 3. Create a Referrer and a new Invitee user
        $referrer = User::factory()->create(['current_rank_key' => 'bronze']); // Referrer is Bronze, multiplier is 1.2
        $invitee = User::factory()->create(['referred_by_user_id' => $referrer->id, 'current_rank_key' => 'member']);

        // Create a default address for the user (required for redemption)
        $address = \Database\Factories\UserAddressFactory::new()->default()->create([
            'user_id' => $invitee->id,
            'first_name' => 'Test',
            'last_name' => 'User',
            'address_1' => '123 Test St',
            'city' => 'Test City',
            'state' => 'CO',
            'postal_code' => '80013',
            'country' => 'US',
        ]);

        // Manually create the referral link record, as the event would have done
        Referral::factory()->create([
            'referrer_user_id' => $referrer->id,
            'invitee_user_id' => $invitee->id,
            'status' => 'pending', // IMPORTANT: It must be pending before the scan
        ]);

        // 4. Create the scannable Product and its Reward Code
        $scannableProduct = RewardItem::factory()->create(['points_award' => 100]);
        $rewardCode = RewardCode::factory()->create([
            'product_id' => $scannableProduct->id,
            'is_used' => false,
        ]);

        // 5. Ensure queues are faked to catch background jobs
        Queue::fake();

        // --------------------------------------------------------------------
        // ACT: Perform the action we are testing.
        // --------------------------------------------------------------------

        // Authenticate as the new user and hit the claim endpoint.
        $response = $this->actingAs($invitee)->postJson('/api/v1/actions/claim', [
            'code' => $rewardCode->code,
        ]);


        // --------------------------------------------------------------------
        // ASSERT: Verify that all expected outcomes have occurred.
        // --------------------------------------------------------------------

        // 1. Assert the API response is successful and contains the correct data.
        $response->assertCreated();  // API returns 201 Created, not 200 OK
        $response->assertJson([
            'success' => true,
            'is_authentic' => true,
            'product_name' => $scannableProduct->name,
            'points_earned' => 0, // First scan awards 0 points, only Welcome Gift
        ]);

        // 2. Assert the user's points balance was NOT updated (first scan = no points).
        $this->assertEquals(0, $invitee->fresh()->points_balance);
        $this->assertEquals(0, $invitee->fresh()->lifetime_points);

        // 3. Assert the Reward Code was correctly marked as used.
        $this->assertDatabaseHas('reward_codes', [
            'id' => $rewardCode->id,
            'is_used' => true,
            'user_id' => $invitee->id,
        ]);

        // 4. Assert the Welcome Gift order was created (CRITICAL SYNCHRONOUS ACTION).
        $this->assertDatabaseHas('orders', [
            'user_id' => $invitee->id,
            'is_canna_redemption' => true,
            'notes' => 'Redeemed with CannaRewards points.', // This indicates it came from the redemption service
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => Order::first()->id,
            'product_id' => $welcomeProduct->id,
        ]);

        // 5. Assert the Referral was converted (CRITICAL SYNCHRONOUS ACTION).
        $this->assertDatabaseHas('referrals', [
            'referrer_user_id' => $referrer->id,
            'invitee_user_id' => $invitee->id,
            'status' => 'converted',
        ]);

        // 6. Assert the bonus points job for the REFERRER was dispatched to the queue.
        // The bonus itself is asynchronous, but the conversion that triggers it is synchronous.
        Queue::assertPushed(\App\Jobs\AwardReferralBonus::class, function ($job) use ($referrer) {
            return $job->referrer->id === $referrer->id;
        });

        // 7. Assert that non-critical events were still dispatched for background listeners.
        Queue::assertPushed(\Illuminate\Events\CallQueuedListener::class, function ($job) {
            // Check if the AchievementListener was queued for the FirstProductScanned event
            return $job->class === 'App\Listeners\AchievementListener' &&
                   $job->data[0] instanceof \App\Events\FirstProductScanned;
        });
    }

    // You can add more tests for edge cases here later.
    // e.g., test('a_scan_with_an_invalid_code_returns_a_422_error')
    // e.g., test('a_second_scan_grants_points_but_does_not_award_a_welcome_gift')
}
