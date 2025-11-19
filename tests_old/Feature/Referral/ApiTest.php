<?php

namespace Tests\Feature\Referral;

use Tests\TestCase;
use App\Models\User;
use App\Models\Referral;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_fetch_their_referral_data(): void
    {
        // Create a referrer
        $referrer = User::factory()->create([
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'email' => 'jane@example.com',
            'referral_code' => 'JANETEST',
        ]);

        // Create a pending referral
        $invitee1 = User::factory()->create();
        Referral::create([
            'referrer_user_id' => $referrer->id,
            'invitee_user_id' => $invitee1->id,
            'status' => 'pending',
        ]);

        // Create a converted referral
        $invitee2 = User::factory()->create();
        Referral::create([
            'referrer_user_id' => $referrer->id,
            'invitee_user_id' => $invitee2->id,
            'status' => 'converted',
            'converted_at' => now(),
            'bonus_points_awarded' => 500,
        ]);

    $response = $this->actingAs($referrer)->getJson('/api/v1/referrals');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'pending_referrals' => [
                    '*' => [
                        'id',
                        'invitee_name',
                        'invitee_email',
                        'status',
                        'created_at',
                    ]
                ],
                'converted_referrals' => [
                    '*' => [
                        'id',
                        'invitee_name',
                        'invitee_email',
                        'status',
                        'converted_at',
                        'bonus_points_awarded',
                        'created_at',
                    ]
                ]
            ]);
    }
}