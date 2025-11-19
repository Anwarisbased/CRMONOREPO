<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;
use App\Models\User;
use App\Events\UserCreated;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_register_a_new_user_successfully(): void
    {
    $response = $this->postJson('/api/v1/auth/register', [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'agreed_to_terms' => true,
        ]);

        $response
            ->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'User registered successfully'
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
            'first_name' => 'John',
            'last_name' => 'Doe',
        ]);
    }

    public function test_registration_fails_if_email_is_taken(): void
    {
        User::factory()->create(['email' => 'john@example.com']);

    $response = $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'agreed_to_terms' => true,
        ]);

        $response
            ->assertStatus(422)
            ->assertJson([
                'message' => 'An account with that email already exists.',
                'errors' => [
                    'email' => ['An account with that email already exists.']
                ]
            ]);
    }

    public function test_registration_fails_without_required_fields(): void
    {
    $response = $this->postJson('/api/v1/auth/register', [
            'password' => 'password123',
        ]);

        $response
            ->assertStatus(422)
            ->assertJson([
                'message' => 'The first name field is required. (and 2 more errors)',
                'errors' => [
                    'first_name' => ['The first name field is required.'],
                    'email' => ['The email field is required.'],
                    'agreed_to_terms' => ['The agreed to terms field is required.']
                ]
            ]);
    }

    public function test_registration_dispatches_user_created_event(): void
    {
        Event::fake();

    $response = $this->postJson('/api/v1/auth/register', [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'agreed_to_terms' => true,
        ]);

        Event::assertDispatched(UserCreated::class);
    }

    public function test_registration_with_valid_referral_code_links_users(): void
    {
        $referrer = User::factory()->create(['referral_code' => 'REF123']);
        
    $response = $this->postJson('/api/v1/auth/register', [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'agreed_to_terms' => true,
            'referral_code_used' => 'REF123',
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
            'referred_by_user_id' => $referrer->id,
        ]);
    }

    public function test_registration_with_invalid_referral_code_fails(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'agreed_to_terms' => true,
            'referral_code_used' => 'NONEXISTENT',
        ]);

        $response
            ->assertStatus(422)
            ->assertJson([
                'message' => 'The selected referral code used is invalid.',
                'errors' => [
                    'referral_code_used' => ['The selected referral code used is invalid.']
                ]
            ]);
    }
}