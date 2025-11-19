<?php

namespace Tests\Feature\Profile;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;

class ProfileManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_profile(): void
    {
    $response = $this->getJson('/api/v1/profile');

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_retrieve_their_profile(): void
    {
        $user = User::factory()->create();

    $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/profile');

        $response
            ->assertStatus(200)
            ->assertJson([
                'success' => true
            ]);

        $this->assertArrayHasKey('data', $response->json());
    }

    public function test_authenticated_user_can_update_their_profile(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/profile', [  // Using PUT method as specified in the route
                'first_name' => 'Jane',
                'last_name' => 'Smith',
                'phone_number' => '555-1234',
            ]);

        $response
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Profile updated successfully'
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'phone_number' => '555-1234',
        ]);
    }

    public function test_profile_update_fails_with_invalid_data(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/profile', [  // Using PUT method as specified in the route
                'phone_number' => 'this is not a valid phone number that exceeds max length requirements',
            ]);

        $response->assertStatus(422);
    }
}