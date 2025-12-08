<?php

namespace App\Services;

use App\Enums\ActionType;
use App\Events\UserPointsGranted;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Economy Service
 * Refactored: Primitives only, no Value Objects.
 */
class EconomyService
{
    private RankService $rankService;

    // Removed unused contextBuilder property

    private ActionLogService $actionLogService;

    public function __construct(
        RankService $rankService,
        ContextBuilderService $contextBuilder,
        ActionLogService $actionLogService
    ) {
        $this->rankService = $rankService;
        // $this->contextBuilder = $contextBuilder; // Unused
        $this->actionLogService = $actionLogService;
    }

    public function grantPoints(\App\Models\User $user, int $basePoints, string $description): void
    {
        // Get the user's current, full rank object from the single source of truth.
        $rank = $this->rankService->determineRankForUser($user);
        $finalPoints = floor($basePoints * $rank->point_multiplier);

        DB::transaction(function () use ($user, $finalPoints, $description, $basePoints, $rank) {
            // RELOAD User with Lock to prevent race condition
            $user = $user->newQuery()->lockForUpdate()->find($user->id);

            // Get the current points balance from the user model
            $currentPoints = (int) $user->points_balance;

            // Get the current lifetime points from the dedicated database column
            $currentLifetimePoints = (int) $user->lifetime_points;

            // Calculate new balances
            $newPointsBalance = $currentPoints + $finalPoints;
            $newLifetimePoints = $currentLifetimePoints + ($finalPoints > 0 ? $finalPoints : 0);

            // Update only the database columns (single source of truth)
            $user->update([
                'points_balance' => $newPointsBalance,
                'lifetime_points' => $newLifetimePoints,
            ]);

            // Log the points grant using ActionLogService
            $log_meta_data = [
                'description' => $description,
                'points_change' => $finalPoints,
                'new_balance' => $newPointsBalance,
                'base_points' => $basePoints,
                'multiplier_applied' => $rank->point_multiplier,
            ];

            $this->actionLogService->record(
                $user->id,
                ActionType::GRANT_POINTS->value,
                0,
                $log_meta_data
            );
        });

        // Announce that points were successfully granted.
        UserPointsGranted::dispatch($user, $user->points_balance, $user->lifetime_points);
    }

    /**
     * Calculates the final points that would be awarded to a user based on their rank multiplier
     *
     * @param  \App\Models\User  $user  The user for whom to calculate points
     * @param  int  $basePoints  The base points to be multiplied
     * @return int The final points after applying the rank multiplier
     */
    public function calculateAwardedPoints(\App\Models\User $user, int $basePoints): int
    {
        $rank = $this->rankService->determineRankForUser($user);

        return (int) floor($basePoints * $rank->point_multiplier);
    }

    /**
     * Deducts points from the user's balance.
     *
     * @param  \App\Models\User  $user  The user to deduct points from
     * @param  int  $points  The number of points to deduct
     * @param  string  $description  Description of why points are being deducted
     */
    public function deductPoints(\App\Models\User $user, int $points, string $description): void
    {
        // Force positive integer to prevent negative exploit
        $points = abs($points);

        // Get the current points balance from the user model
        $currentPoints = (int) $user->points_balance;

        if ($currentPoints < $points) {
            throw new Exception('Insufficient points for deduction');
        }

        DB::transaction(function () use ($user, $points, $description) {
            // RELOAD User with Lock to prevent race condition
            $user = $user->newQuery()->lockForUpdate()->find($user->id);

            // Re-check balance after lock
            $currentPoints = (int) $user->points_balance;
            if ($currentPoints < $points) {
                throw new Exception('Insufficient points for deduction');
            }

            // Update only the database column (single source of truth)
            $newBalance = $currentPoints - $points;

            $user->update([
                'points_balance' => $newBalance,
            ]);

            // Log the points deduction using ActionLogService
            $log_meta_data = [
                'description' => $description,
                'points_change' => -$points,
                'new_balance' => $newBalance,
            ];

            $this->actionLogService->record(
                $user->id,
                ActionType::DEDUCT_POINTS->value,
                0,
                $log_meta_data
            );
        });
    }
}
