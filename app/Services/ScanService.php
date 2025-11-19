<?php

namespace App\Services;

use App\Data\ScanResultData;
use App\Models\User;
use App\Models\Product;
use App\Models\RewardCode as RewardCodeModel;
use App\Models\ActionLog;
use App\Events\FirstProductScanned;
use App\Events\StandardProductScanned;
use App\Domain\ValueObjects\UserId;
use App\Domain\ValueObjects\Sku;
use App\Domain\ValueObjects\RewardCode as RewardCodeVO;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

class ScanService
{
    public function __construct(
        private EconomyService $economyService,
        private FirstScanBonusService $firstScanBonusService
    ) {}

    public function processScan(User $user, string $code): ScanResultData
    {
        \Log::info('ScanService: Processing scan', [
            'user_id' => $user->id,
            'code' => $code,
        ]);

        // Capture initial points balance
        $initialPointsBalance = $user->points_balance;

        // Validation Step 1 (Code):
        $rewardCode = RewardCodeModel::where('code', $code)
            ->where('is_used', 0)
            ->select('id', 'sku', 'product_id', 'batch_id')
            ->first();

        if (!$rewardCode) {
            \Log::warning('ScanService: Invalid or used code', [
                'user_id' => $user->id,
                'code' => $code,
            ]);
            throw ValidationException::withMessages(['code' => 'This code is invalid or has already been used.']);
        }

        // Validation Step 2 (Product):
        $productId = Product::where('sku', $rewardCode->sku)->value('id');
        if (!$productId) {
            \Log::error('ScanService: Product not found for SKU', [
                'user_id' => $user->id,
                'sku' => $rewardCode->sku,
            ]);
            throw new \Illuminate\Database\Eloquent\ModelNotFoundException("Product with SKU {$rewardCode->sku} not found.");
        }

        // The Point of No Return (Database Transaction):
        DB::transaction(function () use ($rewardCode, $user) {
            // Step 3a (Mark Code Used)
            RewardCodeModel::where('id', $rewardCode->id)
                ->update([
                    'is_used'    => 1,
                    'user_id'    => $user->id,
                    'claimed_at' => now()
                ]);

            // Step 3b (Log the Action)
            ActionLog::create([
                'user_id' => $user->id,
                'action_type' => 'scan',
                'object_id' => $rewardCode->product_id ?? 0,
                'meta_data' => null,
                'result' => true,
                'created_at' => now(),
            ]);

            \Log::info('ScanService: Code marked as used and action logged', [
                'user_id' => $user->id,
                'reward_code_id' => $rewardCode->id,
            ]);
        });

        // Determine User State:
        $scanCount = ActionLog::where('user_id', $user->id)
            ->where('action_type', 'scan')
            ->count();
        $isFirstScan = ($scanCount === 1);

        // SYNCHRONOUS POINTS GRANTING
        $rewardCode->load('product'); // Eager load product to avoid lazy loading issues
        $product = $rewardCode->product;
        $basePoints = $product->points_award ?? 0;

        // Calculate points that will be earned using the same logic as EconomyService
        $pointsEarned = $this->economyService->calculateAwardedPoints($user, $basePoints);

        // Synchronously grant points
        $this->economyService->grantPoints($user, $basePoints, 'Product Scan: ' . $product->name);

        // Refresh user model to get updated points_balance after grant
        $user->refresh();

        // Handle first scan welcome gift
        if ($isFirstScan) {
            $this->firstScanBonusService->awardWelcomeGift($user);
        }

        // STILL DISPATCH EVENTS for other listeners (Achievements, Referrals, Rules)
        if ($isFirstScan) {
            \Log::info('ScanService: Dispatching FirstProductScanned event', [
                'user_id' => $user->id,
                'product_id' => $product->id,
                'points_awarded' => $basePoints,
            ]);
            Event::dispatch(new FirstProductScanned($user, $product, $basePoints));
        } else {
            \Log::info('ScanService: Dispatching StandardProductScanned event', [
                'user_id' => $user->id,
                'product_id' => $product->id,
                'points_awarded' => $basePoints,
            ]);
            Event::dispatch(new StandardProductScanned($user, $product, $basePoints));
        }

        \Log::info('ScanService: Scan processing completed', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'is_first_scan' => $isFirstScan,
            'points_awarded' => $basePoints,
            'points_earned' => $pointsEarned,
            'new_balance' => $user->points_balance,
        ]);

        // Construct and return DTO
        return ScanResultData::fromModel(
            $rewardCode,
            $pointsEarned,
            $user->points_balance,
            true, // isAuthentic
            'Scan successful'
        );
    }
}