<?php

namespace Tests\Feature\Events;

use App\Events\FirstProductScanned;
use App\Events\StandardProductScanned;
use App\Models\Product;
use App\Models\User;
use App\Services\ScanService;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class EventPayloadTest extends TestCase
{
    public function test_it_dispatches_product_scanned_event_with_typed_properties(): void
    {
        Event::fake();

        // Create a User and a Product
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'points_award' => 100
        ]);

        // Create a reward code for the product with unique code
        $rewardCode = \App\Models\RewardCode::create([
            'code' => 'TESTCODE' . uniqid(),
            'product_id' => $product->id,
            'sku' => $product->sku,
            'is_used' => false
        ]);

        // Instantiate and call the ScanService::processScan method
        $scanService = app(ScanService::class);
        $scanService->processScan($user, $rewardCode->code);

        // Use Event::assertDispatched to check that either FirstProductScanned or StandardProductScanned was dispatched
        // Since this is the first scan, we expect FirstProductScanned
        Event::assertDispatched(FirstProductScanned::class, function ($event) use ($user, $product) {
            return $event->user->id === $user->id && $event->product->id === $product->id;
        });
    }
    
    public function test_it_dispatches_standard_product_scanned_for_subsequent_scans(): void
    {
        Event::fake();

        // Create a User and a Product
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'points_award' => 100
        ]);

        // First scan to mark this as not the first scan anymore
        $actionLog = \App\Models\ActionLog::create([
            'user_id' => $user->id,
            'action_type' => 'scan',
            'object_id' => $product->id,
            'meta_data' => null,
            'result' => true,
            'created_at' => now()->subMinute(),
        ]);

        // Create a reward code for the product
        $rewardCode = \App\Models\RewardCode::create([
            'code' => 'TESTCODE456',
            'product_id' => $product->id,
            'sku' => $product->sku,
            'is_used' => false
        ]);

        // Instantiate and call the ScanService::processScan method
        $scanService = app(ScanService::class);
        $scanService->processScan($user, $rewardCode->code);

        // For subsequent scans, we expect StandardProductScanned
        Event::assertDispatched(StandardProductScanned::class, function ($event) use ($user, $product) {
            return $event->user->id === $user->id && $event->product->id === $product->id;
        });
    }
}