<?php
namespace App\Services;

use App\Domain\MetaKeys;
use App\Domain\ValueObjects\UserId;
use App\Events\PointsToBeGranted;
use App\Events\UserPointsGranted;
use App\Policies\AuthorizationPolicyInterface;
use App\Policies\ValidationPolicyInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Exception;
use Psr\Container\ContainerInterface;

class EconomyService {
    private RankService $rankService;
    private ContextBuilderService $contextBuilder;

    public function __construct(
        RankService $rankService,
        ContextBuilderService $contextBuilder
    ) {
        $this->rankService = $rankService;
        $this->contextBuilder = $contextBuilder;
    }

    public function grantPoints(\App\Models\User $user, int $basePoints, string $description): void
    {
        // Get the user's current, full rank object from the single source of truth.
        $rank = $this->rankService->determineRankForUser($user);
        $finalPoints = floor($basePoints * $rank->point_multiplier);

        DB::transaction(function () use ($user, $finalPoints, $description, $basePoints, $rank) {
            // Get the current points balance from the user model
            $currentPoints = (int) $user->points_balance;
            
            // Get the current lifetime points from meta or database
            $userMeta = $user->meta ?: [];
            $currentLifetimePoints = (int) ($userMeta[MetaKeys::LIFETIME_POINTS] ?? $user->lifetime_points ?? 0);
            
            // Calculate new balances
            $newPointsBalance = $currentPoints + $finalPoints;
            $newLifetimePoints = $currentLifetimePoints + ($finalPoints > 0 ? $finalPoints : 0);
            
            // Update both database field and meta field to keep them in sync
            $user->update([
                'points_balance' => $newPointsBalance,
                'lifetime_points' => $newLifetimePoints,
                'meta' => array_merge($userMeta, [
                    MetaKeys::POINTS_BALANCE => $newPointsBalance,
                    MetaKeys::LIFETIME_POINTS => $newLifetimePoints
                ])
            ]);
            
            // Create ActionLog for the points granted
            $log_meta_data = [
                'description' => $description,
                'points_change' => $finalPoints,
                'new_balance' => $newPointsBalance,
                'base_points' => $basePoints,
                'multiplier_applied' => $rank->point_multiplier,
            ];
            
            \App\Models\ActionLog::create([
                'user_id' => $user->id,
                'action_type' => 'points_granted',
                'object_id' => 0,
                'meta_data' => json_encode($log_meta_data),
                'result' => true,
                'created_at' => now(),
            ]);
        });

        // Announce that points were successfully granted.
        UserPointsGranted::dispatch($user, $user->points_balance, $user->lifetime_points);
    }

    /**
     * Calculates the final points that would be awarded to a user based on their rank multiplier
     *
     * @param \App\Models\User $user The user for whom to calculate points
     * @param int $basePoints The base points to be multiplied
     * @return int The final points after applying the rank multiplier
     */
    public function calculateAwardedPoints(\App\Models\User $user, int $basePoints): int
    {
        $rank = $this->rankService->determineRankForUser($user);
        return floor($basePoints * $rank->point_multiplier);
    }

    /**
     * Deducts points from the user's balance.
     *
     * @param \App\Models\User $user The user to deduct points from
     * @param int $points The number of points to deduct
     * @param string $description Description of why points are being deducted
     * @return void
     */
    public function deductPoints(\App\Models\User $user, int $points, string $description): void
    {
        // Get the current points balance from the user model
        $currentPoints = (int) $user->points_balance;

        if ($currentPoints < $points) {
            throw new Exception('Insufficient points for deduction');
        }

        DB::transaction(function () use ($user, $points, $description, $currentPoints) {
            // Update both the database field and the meta field to keep them in sync
            $newBalance = $currentPoints - $points;

            $userMeta = $user->meta ?: [];
            $user->update([
                'points_balance' => $newBalance,
                'meta' => array_merge($userMeta, [
                    MetaKeys::POINTS_BALANCE => $newBalance
                ])
            ]);

            // Create ActionLog for the points deducted
            $log_meta_data = [
                'description' => $description,
                'points_change' => -$points,
                'new_balance' => $newBalance,
            ];

            \App\Models\ActionLog::create([
                'user_id' => $user->id,
                'action_type' => 'points_deducted',
                'object_id' => 0,
                'meta_data' => json_encode($log_meta_data),
                'result' => true,
                'created_at' => now(),
            ]);
        });
    }
}