<?php

namespace Tests\Feature\Referral;

use Tests\TestCase;
use App\Models\User;
use App\Models\Referral;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;

class RegistrationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_user_registration_generates_a_referral_code(): void
    {
    $response = $this->postJson('/api/v1/auth/register', [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'phone' => '+1234567890',
            'agreed_to_terms' => true,
        ]);

        $response->assertStatus(201);

        $user = User::where('email', 'john@example.com')->first();
        $this->assertNotNull($user->referral_code);
        $this->assertStringStartsWith('JOH', $user->referral_code);
    }

    public function test_registering_with_a_valid_referral_code_creates_a_referral_record(): void
    {
        // Create referrer
        $referrer = User::factory()->create([
            'first_name' => 'Jane',
            'referral_code' => 'JANETEST',
        ]);

        // Register invitee with referrer's code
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

        // Check that referral record exists
        $this->assertDatabaseHas('referrals', [
            'referrer_user_id' => $referrer->id,
            'invitee_user_id' => User::where('email', 'bob@example.com')->first()->id,
            'status' => 'pending',
        ]);

        // Check that the invitee has referred_by_user_id set
        $invitee = User::where('email', 'bob@example.com')->first();
        $this->assertEquals($referrer->id, $invitee->referred_by_user_id);
    }
}