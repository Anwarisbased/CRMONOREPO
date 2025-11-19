<?php

namespace Tests\Feature\Services;

use App\Models\User;
use App\Models\Product;
use App\Models\RewardCode;
use App\Services\ScanService;
use App\Events\FirstProductScanned;
use App\Events\StandardProductScanned;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ScanServiceRefactorTest extends TestCase
{
    use RefreshDatabase;

    protected ScanService $scanService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->scanService = app(ScanService::class);
    }

    #[Test]
    public function it_processes_a_scan_successfully_without_repository(): void
    {
        Event::fake(); // Fake events for testing

        $user = User::factory()->create();
        $product = Product::factory()->create([
            'sku' => 'TEST-SKU-123',
            'points_award' => 50
        ]);

        $rewardCode = RewardCode::create([
            'code' => 'TEST-CODE-123',
            'sku' => 'TEST-SKU-123',
            'is_used' => false,
            'batch_id' => 1
        ]);

        $this->scanService->processScan($user, $rewardCode->code);

        // Check that the reward_codes table was updated to mark the code as used
        $this->assertDatabaseHas('reward_codes', [
            'id' => $rewardCode->id,
            'is_used' => 1,
            'user_id' => $user->id
        ]);

        // Check that the correct event was dispatched
        Event::assertDispatched(FirstProductScanned::class);
    }
    
    #[Test]
    public function it_throws_an_exception_for_an_invalid_code_without_repository(): void
    {
        $user = User::factory()->create();
        
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $scanService = app(ScanService::class);
        $scanService->processScan($user, 'INVALID-CODE');
    }
}