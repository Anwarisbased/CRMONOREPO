<?php

namespace Tests\Feature\Services;

use App\Models\User;
use App\Services\StandardScanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StandardScanServiceTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_correctly_grants_points_for_a_standard_scan(): void
    {
        // Create a user with 0 points
        $user = User::factory()->create([
            'points_balance' => 0
        ]);
        
        // Create a product with points to award
        $product = \App\Models\Product::factory()->create([
            'points_award' => 50
        ]);

        // Create payload mimicking the data the service expects
        $payload = [
            'user_snapshot' => [
                'identity' => [
                    'user_id' => $user->id,
                ]
            ],
            'product_snapshot' => [
                'identity' => [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                ]
            ]
        ];

        // Instantiate the StandardScanService using the container
        $standardScanService = app(StandardScanService::class);

        // Call the grantPointsForStandardScan method
        $standardScanService->grantPointsForStandardScan($payload);

        // Check that the user's points_balance was correctly updated
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'points_balance' => 50  // Original 0 + 50 points awarded
        ]);
    }
}