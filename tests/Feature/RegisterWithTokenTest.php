<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\RegistrationToken;
use App\Models\User;
use App\Models\Product;
use App\Events\FirstProductScanned;
use Illuminate\Support\Facades\Event;

class RegisterWithTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_with_valid_token_creates_user_and_marks_token_used()
    {
        // Create a registration token
        $token = RegistrationToken::create([
            'token' => 'test-token-123',
            'claim_code' => null,
            'used_at' => null,
        ]);

        $payload = [
            'email' => 'newuser@example.test',
            'password' => 'password123',
            'firstName' => 'New',
            'lastName' => 'User',
            'agreedToTerms' => true,
            'registration_token' => $token->token,
        ];

        $response = $this->postJson('/api/v1/auth/register-with-token', $payload);

        $response->assertStatus(201);
        $response->assertJsonStructure(['success', 'data' => ['token', 'user'], 'message']);
        $this->assertTrue($response->json('success'));

        // User created
        $this->assertDatabaseHas('users', ['email' => 'newuser@example.test']);

        // Token marked used
        $token->refresh();
        $this->assertNotNull($token->used_at, 'Expected registration token to be marked as used');
    }

    public function test_register_with_claim_code_dispatches_first_product_scanned()
    {
        Event::fake();

        // Create a product that maps to a claim code
        $product = Product::create([
            'name' => 'Reward Product',
            'reward_code' => 'CLAIM-ABC-123',
            'price' => 0,
        ]);

        // Create a registration token with claim_code
        $token = RegistrationToken::create([
            'token' => 'claim-token-456',
            'claim_code' => $product->reward_code,
            'used_at' => null,
        ]);

        $payload = [
            'email' => 'claimer@example.test',
            'password' => 'password123',
            'firstName' => 'Claimer',
            'lastName' => 'User',
            'agreedToTerms' => true,
            'registration_token' => $token->token,
        ];

        $response = $this->postJson('/api/v1/auth/register-with-token', $payload);

        $response->assertStatus(201);

        // FirstProductScanned event should be dispatched
        Event::assertDispatched(FirstProductScanned::class);
    }

    public function test_register_with_invalid_token_returns_403()
    {
        $payload = [
            'email' => 'badtoken@example.test',
            'password' => 'password123',
            'firstName' => 'Bad',
            'lastName' => 'Token',
            'agreedToTerms' => true,
            'registration_token' => 'non-existent-token',
        ];

        $response = $this->postJson('/api/v1/auth/register-with-token', $payload);

        $response->assertStatus(403);
        $this->assertStringContainsString('Invalid or expired registration token', $response->json('message'));
    }

    public function test_register_with_used_token_returns_403()
    {
        // Create a registration token and mark it used
        $token = RegistrationToken::create([
            'token' => 'used-token-789',
            'claim_code' => null,
            'used_at' => now(),
        ]);

        $payload = [
            'email' => 'used@example.test',
            'password' => 'password123',
            'firstName' => 'Used',
            'lastName' => 'Token',
            'agreedToTerms' => true,
            'registration_token' => $token->token,
        ];

        $response = $this->postJson('/api/v1/auth/register-with-token', $payload);

        $response->assertStatus(403);
        $this->assertStringContainsString('Invalid or expired registration token', $response->json('message'));
    }
}
