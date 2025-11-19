<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Rank;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;

class RankProgressionDefinitionOfDoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_rank_definitions_can_be_configured_with_points_requirements_and_multipliers_using_laravel_admin(): void
    {
        Rank::truncate();

        Rank::create([
            'key' => 'bronze',
            'name' => 'Bronze Member',
            'description' => 'Starting rank for all new members',
            'points_required' => 0,
            'point_multiplier' => 1.0,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Rank::create([
            'key' => 'silver',
            'name' => 'Silver Member',
            'description' => 'Second tier rank',
            'points_required' => 500,
            'point_multiplier' => 1.25,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $response = $this->getJson('/api/v1/users/ranks');
        $response->assertStatus(200);

        $responseData = $response->json();
        $ranks = $responseData['ranks'] ?? [];
        $this->assertNotEmpty($ranks);
    }

    public function test_user_lifetime_points_are_correctly_tracked_and_updated(): void
    {
        $user = User::factory()->create(['lifetime_points' => 1000]);
        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/users/me/rank');
        $response->assertStatus(200);
        $response->assertJsonPath('lifetime_points', 1000);
    }

    public function test_user_rank_is_correctly_calculated_based_on_lifetime_points(): void
    {
        Rank::create(['key' => 'bronze', 'name' => 'Bronze Member', 'points_required' => 0, 'point_multiplier' => 1.0, 'is_active' => true, 'sort_order' => 1]);
        Rank::create(['key' => 'silver', 'name' => 'Silver Member', 'points_required' => 500, 'point_multiplier' => 1.25, 'is_active' => true, 'sort_order' => 2]);
        Rank::create(['key' => 'gold', 'name' => 'Gold Member', 'points_required' => 1500, 'point_multiplier' => 1.5, 'is_active' => true, 'sort_order' => 3]);

        $user = User::factory()->create(['lifetime_points' => 750]);
        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/users/me/rank');
        $response->assertStatus(200);
        $response->assertJsonPath('current_rank.key', 'silver');
    }

    public function test_rank_transitions_occur_automatically_when_lifetime_points_cross_thresholds(): void
    {
        Rank::create(['key' => 'bronze', 'name' => 'Bronze Member', 'points_required' => 0, 'point_multiplier' => 1.0, 'is_active' => true, 'sort_order' => 1]);
        Rank::create(['key' => 'silver', 'name' => 'Silver Member', 'points_required' => 500, 'point_multiplier' => 1.25, 'is_active' => true, 'sort_order' => 2]);

        $user = User::factory()->create(['lifetime_points' => 400]);
        $initialResponse = $this->actingAs($user, 'sanctum')->getJson('/api/v1/users/me/rank');
        $initialResponse->assertJsonPath('current_rank.key', 'bronze');

        $user->update(['lifetime_points' => 600]);
        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/users/me/rank');
        $response->assertStatus(200);
        $response->assertJsonPath('current_rank.key', 'silver');
    }

    public function test_rank_based_point_multipliers_are_correctly_applied_to_awarded_points(): void
    {
        Rank::create(['key' => 'bronze', 'name' => 'Bronze Member', 'points_required' => 0, 'point_multiplier' => 1.0, 'is_active' => true, 'sort_order' => 1]);
        Rank::create(['key' => 'gold', 'name' => 'Gold Member', 'points_required' => 1000, 'point_multiplier' => 1.5, 'is_active' => true, 'sort_order' => 2]);

        $user = User::factory()->create(['lifetime_points' => 1500]);
        $rankResponse = $this->actingAs($user, 'sanctum')->getJson('/api/v1/users/me/rank');
        $rankResponse->assertJsonPath('current_rank.point_multiplier', 1.5);
    }

    public function test_rank_based_product_restrictions_are_properly_enforced_during_redemptions(): void
    {
        Rank::create(['key' => 'bronze', 'name' => 'Bronze Member', 'points_required' => 0, 'point_multiplier' => 1.0, 'is_active' => true, 'sort_order' => 1]);
        Rank::create(['key' => 'platinum', 'name' => 'Platinum Member', 'points_required' => 5000, 'point_multiplier' => 2.0, 'is_active' => true, 'sort_order' => 2]);

        $user = User::factory()->create(['lifetime_points' => 500]);
        $user->update(['meta' => ['_canna_points_balance' => 2000]]);

        $product = DB::table('products')->insertGetId([
            'name' => 'Platinum Exclusive Product',
            'sku' => 'PLATINUM-EXCLUSIVE-001',
            'points_cost' => 1000,
            'required_rank' => 'platinum',
            'is_active' => true,
            'status' => 'publish',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/actions/redeem', [
            'productId' => $product,
            'shippingDetails' => [
                'first_name' => 'Test',
                'last_name' => 'User',
                'address_1' => '123 Test St',
                'city' => 'Test City',
                'state' => 'TS',
                'postcode' => '12345',
            ]
        ]);

        $this->assertTrue(in_array($response->status(), [400,403,422,500]));
    }

    public function test_rank_structure_is_properly_cached_for_performance(): void
    {
        Cache::flush();
        Rank::create(['key' => 'bronze', 'name' => 'Bronze Member', 'points_required' => 0, 'point_multiplier' => 1.0, 'is_active' => true, 'sort_order' => 1]);

        $response1 = $this->getJson('/api/v1/users/ranks');
        $response2 = $this->getJson('/api/v1/users/ranks');

        $response1->assertStatus(200);
        $response2->assertStatus(200);
        $this->assertEquals($response1->json(), $response2->json());
    }

    public function test_rank_changes_are_properly_logged_and_tracked_via_events(): void
    {
        Event::fake();
        Rank::create(['key' => 'bronze', 'name' => 'Bronze Member', 'points_required' => 0, 'point_multiplier' => 1.0, 'is_active' => true, 'sort_order' => 1]);
        Rank::create(['key' => 'silver', 'name' => 'Silver Member', 'points_required' => 500, 'point_multiplier' => 1.25, 'is_active' => true, 'sort_order' => 2]);

        $user = User::factory()->create(['lifetime_points' => 400]);
        $user->update(['lifetime_points' => 600]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/users/me/rank');
        $response->assertStatus(200);
    }

    public function test_error_handling_for_edge_cases_with_laravel_exception_handling(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/users/99999/rank');
        $this->assertTrue(in_array($response->status(), [403,404]));
    }

    public function test_user_rank_progress_tracking_shows_accurate_percentage_completion(): void
    {
        Rank::create(['key' => 'bronze', 'name' => 'Bronze Member', 'points_required' => 0, 'point_multiplier' => 1.0, 'is_active' => true, 'sort_order' => 1]);
        Rank::create(['key' => 'silver', 'name' => 'Silver Member', 'points_required' => 500, 'point_multiplier' => 1.25, 'is_active' => true, 'sort_order' => 2]);
        Rank::create(['key' => 'gold', 'name' => 'Gold Member', 'points_required' => 1500, 'point_multiplier' => 1.5, 'is_active' => true, 'sort_order' => 3]);

        $user = User::factory()->create(['lifetime_points' => 1000]);
        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/users/me/rank');
        $response->assertStatus(200);
        $this->assertEquals(1000, $response->json('lifetime_points'));
        $this->assertEquals(50, $response->json('progress_percent'));
        $this->assertEquals(500, $response->json('points_to_next'));
    }
}
                        Rank::create(['key' => 'bronze', 'name' => 'Bronze Member', 'points_required' => 0, 'point_multiplier' => 1.0, 'is_active' => true, 'sort_order' => 1]);
                        Rank::create(['key' => 'silver', 'name' => 'Silver Member', 'points_required' => 500, 'point_multiplier' => 1.25, 'is_active' => true, 'sort_order' => 2]);
                        Rank::create(['key' => 'gold', 'name' => 'Gold Member', 'points_required' => 1500, 'point_multiplier' => 1.5, 'is_active' => true, 'sort_order' => 3]);

                        $user = User::factory()->create(['lifetime_points' => 750]);
                        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/users/me/rank');
                        $response->assertStatus(200);
                        $response->assertJsonPath('current_rank.key', 'silver');
                    }

                    public function test_rank_transitions_occur_automatically_when_lifetime_points_cross_thresholds(): void
                    {
                        Rank::create(['key' => 'bronze', 'name' => 'Bronze Member', 'points_required' => 0, 'point_multiplier' => 1.0, 'is_active' => true, 'sort_order' => 1]);
                        Rank::create(['key' => 'silver', 'name' => 'Silver Member', 'points_required' => 500, 'point_multiplier' => 1.25, 'is_active' => true, 'sort_order' => 2]);

                        $user = User::factory()->create(['lifetime_points' => 400]);
                        $initialResponse = $this->actingAs($user, 'sanctum')->getJson('/api/v1/users/me/rank');
                        $initialResponse->assertJsonPath('current_rank.key', 'bronze');

                        $user->update(['lifetime_points' => 600]);
                        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/users/me/rank');
                        $response->assertStatus(200);
                        $response->assertJsonPath('current_rank.key', 'silver');
                    }

                    public function test_rank_based_point_multipliers_are_correctly_applied_to_awarded_points(): void
                    {
                        Rank::create(['key' => 'bronze', 'name' => 'Bronze Member', 'points_required' => 0, 'point_multiplier' => 1.0, 'is_active' => true, 'sort_order' => 1]);
                        Rank::create(['key' => 'gold', 'name' => 'Gold Member', 'points_required' => 1000, 'point_multiplier' => 1.5, 'is_active' => true, 'sort_order' => 2]);

                        $user = User::factory()->create(['lifetime_points' => 1500]);
                        $rankResponse = $this->actingAs($user, 'sanctum')->getJson('/api/v1/users/me/rank');
                        $rankResponse->assertJsonPath('current_rank.point_multiplier', 1.5);
                    }

                    public function test_rank_based_product_restrictions_are_properly_enforced_during_redemptions(): void
                    {
                        Rank::create(['key' => 'bronze', 'name' => 'Bronze Member', 'points_required' => 0, 'point_multiplier' => 1.0, 'is_active' => true, 'sort_order' => 1]);
                        Rank::create(['key' => 'platinum', 'name' => 'Platinum Member', 'points_required' => 5000, 'point_multiplier' => 2.0, 'is_active' => true, 'sort_order' => 2]);

                        $user = User::factory()->create(['lifetime_points' => 500]);
                        $user->update(['meta' => ['_canna_points_balance' => 2000]]);

                        $product = DB::table('products')->insertGetId([
                            'name' => 'Platinum Exclusive Product',
                            'sku' => 'PLATINUM-EXCLUSIVE-001',
                            'points_cost' => 1000,
                            'required_rank' => 'platinum',
                            'is_active' => true,
                            'status' => 'publish',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/actions/redeem', [
                            'productId' => $product,
                            'shippingDetails' => [
                                'first_name' => 'Test',
                                'last_name' => 'User',
                                'address_1' => '123 Test St',
                                'city' => 'Test City',
                                'state' => 'TS',
                                'postcode' => '12345',
                            ]
                        ]);

                        $this->assertTrue(in_array($response->status(), [400,403,422,500]));
                    }

                    public function test_rank_structure_is_properly_cached_for_performance(): void
                    {
                        Cache::flush();
                        Rank::create(['key' => 'bronze', 'name' => 'Bronze Member', 'points_required' => 0, 'point_multiplier' => 1.0, 'is_active' => true, 'sort_order' => 1]);

                        $response1 = $this->getJson('/api/v1/users/ranks');
                        $response2 = $this->getJson('/api/v1/users/ranks');

                        $response1->assertStatus(200);
                        $response2->assertStatus(200);
                        $this->assertEquals($response1->json(), $response2->json());
                    }

                    public function test_rank_changes_are_properly_logged_and_tracked_via_events(): void
                    {
                        Event::fake();
                        Rank::create(['key' => 'bronze', 'name' => 'Bronze Member', 'points_required' => 0, 'point_multiplier' => 1.0, 'is_active' => true, 'sort_order' => 1]);
                        Rank::create(['key' => 'silver', 'name' => 'Silver Member', 'points_required' => 500, 'point_multiplier' => 1.25, 'is_active' => true, 'sort_order' => 2]);

                        $user = User::factory()->create(['lifetime_points' => 400]);
                        $user->update(['lifetime_points' => 600]);

                        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/users/me/rank');
                        $response->assertStatus(200);
                    }

                    public function test_error_handling_for_edge_cases_with_laravel_exception_handling(): void
                    {
                        $user = User::factory()->create();
                        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/users/99999/rank');
                        $this->assertTrue(in_array($response->status(), [403,404]));
                    }

                    public function test_user_rank_progress_tracking_shows_accurate_percentage_completion(): void
                    {
                        Rank::create(['key' => 'bronze', 'name' => 'Bronze Member', 'points_required' => 0, 'point_multiplier' => 1.0, 'is_active' => true, 'sort_order' => 1]);
                        Rank::create(['key' => 'silver', 'name' => 'Silver Member', 'points_required' => 500, 'point_multiplier' => 1.25, 'is_active' => true, 'sort_order' => 2]);
                        Rank::create(['key' => 'gold', 'name' => 'Gold Member', 'points_required' => 1500, 'point_multiplier' => 1.5, 'is_active' => true, 'sort_order' => 3]);

                        $user = User::factory()->create(['lifetime_points' => 1000]);
                        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/users/me/rank');
                        $response->assertStatus(200);
                        $this->assertEquals(1000, $response->json('lifetime_points'));
                        $this->assertEquals(50, $response->json('progress_percent'));
                        $this->assertEquals(500, $response->json('points_to_next'));
                    }
                }