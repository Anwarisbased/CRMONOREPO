<?php

namespace App\Services;

use App\Data\RankData;
use App\Events\UserRankChanged;
use App\Jobs\NotifyRankChange;
use App\Jobs\UpdateUserRankBenefits;
use App\Models\Rank;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Rank Service
 * Refactored: Primitives only, no Value Objects.
 */
class RankService
{
    private ?array $rankStructureCache = null;

    /**
     * Constructor
     */
    public function __construct()
    {
        // The constructor is now lean. The cache will be loaded on-demand.
    }

    /**
     * Get the full RankData for a specific rank key.
     */
    public function getRankByKey(string $rankKey): ?RankData
    {
        $ranks = $this->getRankStructure();
        foreach ($ranks as $rank) {
            if ($rank->key === $rankKey) {
                return $rank;
            }
        }

        // If rank not found and it's not already looking for 'member', try to get the 'member' rank directly
        if ($rankKey !== 'member') {
            foreach ($ranks as $rank) {
                if ($rank->key === 'member') {
                    return $rank;
                }
            }
        }

        return null;
    }

    /**
     * Get user's rank from Eloquent model (for direct model usage)
     * This is an alias for determineRankForUser for backward compatibility
     */
    public function getUserRankFromModel(User $user): ?Rank
    {
        return $this->determineRankForUser($user);
    }

    /**
     * Get user's lifetime points using primitive ID
     */
    public function getUserLifetimePoints(int $userId): int
    {
        $user = User::find($userId);
        if (! $user) {
            return 0;
        }

        // Read exclusively from the database column
        return $user->lifetime_points;
    }

    /**
     * Get user's lifetime points from Eloquent model
     * This method operates on Eloquent models only (not value objects)
     */
    public function getUserLifetimePointsFromModel(\App\Models\User $user): int
    {
        // Read exclusively from the dedicated column
        return $user->lifetime_points;
    }

    /**
     * Determine rank for user based on their lifetime points
     * This method operates on Eloquent models only (not value objects)
     */
    public function determineRankForUser(User $user): Rank
    {
        $lifetimePoints = $user->lifetime_points ?? 0;
        $ranks = $this->loadRankStructureFromModel();

        // Find the highest rank the user qualifies for
        $qualifyingRanks = $ranks->filter(
            fn ($rank) => $rank->points_required <= $lifetimePoints
        );

        return $qualifyingRanks->last() ?? $this->getDefaultRank();
    }

    public function getRankStructure(): array
    {
        if ($this->rankStructureCache !== null) {
            return $this->rankStructureCache;
        }

        $cacheKey = 'canna_rank_structure_data_v1'; // Bumped version and name
        $cachedRanks = Cache::get($cacheKey);

        // We need to ensure cached ranks are properly hydrated RankData objects
        if (is_array($cachedRanks) && ! empty($cachedRanks) && $cachedRanks[0] instanceof RankData) {
            $this->rankStructureCache = $cachedRanks;

            return $this->rankStructureCache;
        }

        // Fetch ranks from the Eloquent model instead of using defaults
        $eloquentRanks = $this->loadRankStructureFromModel();

        // Convert Eloquent models to Data objects
        $ranks = [];
        foreach ($eloquentRanks as $eloquentRank) {
            $ranks[] = RankData::fromModel($eloquentRank);
        }

        // Ensure ranks are unique and sorted correctly (DESC order by points required)
        $uniqueRanks = [];
        foreach ($ranks as $rank) {
            $uniqueRanks[$rank->key] = $rank;
        }
        $ranks = array_values($uniqueRanks);
        usort($ranks, fn ($a, $b) => $b->pointsRequired <=> $a->pointsRequired);

        Cache::put($cacheKey, $ranks, 12 * 60 * 60); // 12 hours in seconds
        $this->rankStructureCache = $ranks;

        return $this->rankStructureCache;
    }

    /**
     * Load rank structure from Eloquent models
     */
    protected function loadRankStructureFromModel()
    {
        return Cache::remember('rank_structure', 3600, function () {
            $ranks = Rank::active()->ordered()->get();
            // If no ranks found, create a default member rank
            if ($ranks->isEmpty()) {
                $defaultRank = new Rank;
                $defaultRank->key = 'member';
                $defaultRank->name = 'Member';
                $defaultRank->points_required = 0;
                $defaultRank->point_multiplier = 1.0;
                $defaultRank->is_active = true;
                $ranks = collect([$defaultRank]);
            }

            return $ranks;
        });
    }

    /**
     * Get default rank
     */
    private function getDefaultRank(): Rank
    {
        $memberRank = Rank::where('key', 'member')->first();
        if ($memberRank) {
            return $memberRank;
        }

        $lowestRank = Rank::orderBy('points_required')->first();
        if ($lowestRank) {
            return $lowestRank;
        }

        // Create a default member rank if none exists
        $defaultRank = new Rank;
        $defaultRank->key = 'member';
        $defaultRank->name = 'Member';
        $defaultRank->points_required = 0;
        $defaultRank->point_multiplier = 1.0;
        $defaultRank->is_active = true;

        return $defaultRank;
    }

    /**
     * Recalculate and apply rank for user
     */
    public function recalculateAndApplyRank(User $user): void
    {
        $newRank = $this->determineRankForUser($user);
        $currentRankKey = $user->current_rank_key;

        // Ensure newRank exists
        if ($currentRankKey !== $newRank->key) {
            // Update the user model directly
            $user->update(['current_rank_key' => $newRank->key]);

            // Fire event for rank change
            event(new UserRankChanged($user, $newRank));

            // Dispatch jobs for follow-up actions
            UpdateUserRankBenefits::dispatch($user);
            NotifyRankChange::dispatch($user, $newRank);
        }
    }

    /**
     * Get user rank using primitive ID
     */
    public function getUserRank(int $userId): RankData
    {
        $user = User::find($userId);
        if (! $user) {
            // Return default rank if user not found
            $defaultRank = $this->getRankByKey('member');
            if ($defaultRank) {
                return $defaultRank;
            }

            return new RankData(
                key: 'member',
                name: 'Member',
                pointsRequired: 0,
                pointMultiplier: 1.0
            );
        }

        $eloquentRank = $this->determineRankForUser($user);

        // Convert Eloquent model to Data object
        return RankData::fromModel($eloquentRank);
    }

    /**
     * Get rank progress data for a user
     */
    public function getRankProgressData(User $user): array
    {
        $currentRank = $this->determineRankForUser($user);
        $nextRank = $this->getNextRank($currentRank);

        $lifetimePoints = $user->lifetime_points ?? 0;

        $progressData = [
            'current_rank' => [
                'name' => $currentRank->name,
                'key' => $currentRank->key,
                'points_required' => $currentRank->points_required,
            ],
            'next_rank' => null,
            'progress_percentage' => 0,
            'points_needed_for_next_rank' => 0,
        ];

        if ($nextRank) {
            $pointsToNext = max(0, $nextRank->points_required - $lifetimePoints);

            $progressData['next_rank'] = [
                'name' => $nextRank->name,
                'key' => $nextRank->key,
                'points_required' => $nextRank->points_required,
            ];

            $progressData['points_needed_for_next_rank'] = $pointsToNext;

            // Calculate progress as a percentage between current rank and next rank
            $pointsForCurrentRank = $currentRank->points_required;
            $pointsForNextRank = $nextRank->points_required;
            $totalRange = $pointsForNextRank - $pointsForCurrentRank;
            $userRange = $lifetimePoints - $pointsForCurrentRank;

            $progressData['progress_percentage'] = $totalRange > 0 ?
                min(100, max(0, ($userRange / $totalRange) * 100)) : 0;
        } else {
            // If user is at the highest rank
            $progressData['progress_percentage'] = 100;
        }

        return $progressData;
    }

    /**
     * Get rank progress data formatted specifically for the API Contract (Step 2)
     */
    public function getRankProgressForApi(User $user): array
    {
        $currentRank = $this->determineRankForUser($user);
        $nextRank = $this->getNextRank($currentRank);
        $lifetimePoints = $user->lifetime_points ?? 0;

        $isMaxRank = $nextRank === null;
        $pointsRequiredForNext = $isMaxRank ? 0 : $nextRank->points_required;

        // Example logic: progress_percentage = (points_earned_lifetime / points_required_for_next * 100)
        // If max rank, 100%.
        $progressPercentage = 100;
        if (! $isMaxRank && $pointsRequiredForNext > 0) {
            $progressPercentage = min(100, max(0, ($lifetimePoints / $pointsRequiredForNext) * 100));
            // Round to 1 decimal place as per example (33.3)
            $progressPercentage = round($progressPercentage, 1);
        }

        return [
            'current_rank' => $currentRank->name, // "Silver"
            'next_rank' => $isMaxRank ? null : $nextRank->name, // "Gold"
            'points_required_for_next' => $pointsRequiredForNext,
            'points_earned_lifetime' => $lifetimePoints,
            'progress_percentage' => $progressPercentage,
            'is_max_rank' => $isMaxRank,
        ];
    }

    /**
     * Get the next rank after the current rank
     */
    private function getNextRank(Rank $currentRank): ?Rank
    {
        $ranks = $this->loadRankStructureFromModel();

        $currentRankIndex = null;
        foreach ($ranks as $index => $rank) {
            if ($rank->key === $currentRank->key) {
                $currentRankIndex = $index;
                break;
            }
        }

        if ($currentRankIndex !== null && isset($ranks[$currentRankIndex + 1])) {
            return $ranks[$currentRankIndex + 1];
        }

        return null;
    }
}
