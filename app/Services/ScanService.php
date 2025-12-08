<?php

namespace App\Services;

use App\Enums\ActionType;
use App\Events\FirstProductScanned;
// use App\Models\Product;
use App\Events\StandardProductScanned;
use App\Models\ActionLog;
use App\Models\RewardCode as RewardCodeModel;
use App\Models\TenantUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

class ScanService
{
    public function __construct(
        private FirstScanBonusService $firstScanBonusService,
        private ReferralService $referralService
    ) {}

    public function processScan(TenantUser $user, string $code)
    {
        return DB::transaction(function () use ($user, $code) {
            // 1. Validate Code (Locking Row)
            $rewardCode = RewardCodeModel::where('code', $code)->lockForUpdate()->first();
            if (! $rewardCode) throw ValidationException::withMessages(['code' => 'Invalid code.']);
            if ($rewardCode->is_used) throw ValidationException::withMessages(['code' => 'Code already used.']);

            // 2. Resolve Product
            $commercialGoodId = $rewardCode->commercial_good_id;
            if (!$commercialGoodId && $rewardCode->sku) {
                $commercialGood = \App\Models\CommercialGood::where('sku', $rewardCode->sku)->firstOrFail();
                $commercialGoodId = $commercialGood->id;
            }
            if (!$commercialGoodId) throw new \Exception('Product not found for code.');

            // 3. Mark Code as Used
            $rewardCode->update([
                'is_used' => true,
                'user_id' => $user->id,
                'claimed_at' => now(),
                'commercial_good_id' => $commercialGoodId
            ]);

            // 4. Determine "First Scan" State
            // We check the log count *inside* the transaction to ensure accuracy
            $scanCount = ActionLog::where('user_id', $user->id)->where('action_type', 'scan')->count();
            $isFirstScan = ($scanCount === 0);

            /** @var \App\Models\CommercialGood $commercialGood */
            $commercialGood = \App\Models\CommercialGood::find($commercialGoodId);
            $basePoints = $commercialGood->points_awarded ?? 0;
            $pointsEarned = 0;

            // 5. EXPLICIT LOGIC BRANCHING
            // Read this top-to-bottom to understand exactly what the user gets.

            if ($isFirstScan) {
                // FIRST SCAN PATH
                // A. Award Welcome Gift (Critical Business Logic)
                $this->firstScanBonusService->awardWelcomeGift($user);

                // B. Convert Referral (Financial Transaction)
                $this->referralService->processConversion($user);

                // First scan usually awards 0 points for the scan itself (because they got the gift),
                // but this depends on specific business rules. Assuming 0 base points for first scan here.
                $pointsEarned = 0;
            } else {
                // STANDARD SCAN PATH
                // A. Grant Points
                $user->grantPoints($basePoints, 'Product Scan: ' . $commercialGood->name);
                $pointsEarned = $basePoints; // With trait, points awarded equals basePoints
            }

            // 6. Log the Action (Audit Trail)
            ActionLog::create([
                'user_id' => $user->id,
                'action_type' => 'scan',
                'object_id' => $commercialGoodId,
                'meta_data' => ['msrp_cents' => $commercialGood->msrp_cents],
                'result' => true,
                'created_at' => now(),
            ]);

            // 7. Dispatch Events (Gamification / Side Effects Only)
            // These listeners effectively only handle Achievements now.
            if ($isFirstScan) {
                Event::dispatch(new FirstProductScanned($user, $commercialGood, $basePoints));
            } else {
                Event::dispatch(new StandardProductScanned($user, $commercialGood, $basePoints));
            }

            // Return array data since ScanResultData was deleted
            return [
                'reward_code' => $rewardCode,
                'points_earned' => $pointsEarned,
                'new_balance' => $user->refresh()->points_balance, // Get fresh balance after transaction
                'is_batch' => !empty($rewardCode->batch_id),
                'success' => true,
                'message' => 'Scan successful'
            ];
        });
    }
}
