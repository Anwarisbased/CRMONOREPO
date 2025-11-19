<?php
namespace App\Services;

use App\Domain\MetaKeys;
use App\Domain\ValueObjects\Points;
use App\Domain\ValueObjects\RankKey;
use App\Models\Rank;
use App\Models\User;
use App\DTO\RankDTO;
use App\Events\UserRankChanged;
use App\Jobs\UpdateUserRankBenefits;
use App\Jobs\NotifyRankChange;
use Illuminate\Support\Facades\Cache;

class RankService {
    private ?array $rankStructureCache = null;

    public function __construct() {
        // The constructor is now lean. The cache will be loaded on-demand.
    }

    /**
     * Get the full RankDTO for a specific rank key.
     */
    public function getRankByKey(string $rankKey): ?RankDTO {
        $ranks = $this->getRankStructure();
        foreach ($ranks as $rank) {
            if ((string)$rank->key === $rankKey) {
                return $rank;
            }
        }
        
        // If rank not found, return default member rank
        if ($rankKey !== 'member') {
            return $this->getRankByKey('member');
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

    public function getUserLifetimePoints(\App\Domain\ValueObjects\UserId $userId): int {
        // For backward compatibility, we'll keep this method but deprecate it
        // New implementations should use Eloquent models
        $user = User::find($userId->toInt());
        if (!$user) {
            return 0;
        }
        
        $userMeta = $user->meta ?: [];
        return (int) ($userMeta[MetaKeys::LIFETIME_POINTS] ?? $user->lifetime_points ?? 0);
    }
    
    /**
     * Get user's lifetime points from Eloquent model
     * This method operates on Eloquent models only (not value objects)
     */
    public function getUserLifetimePointsFromModel(\App\Models\User $user): int {
        return $user->lifetime_points ?? 0;
    }

    /**
     * Determine rank for user based on their lifetime points
     * This method operates on Eloquent models only (not value objects)
     */
    public function determineRankForUser(User $user): Rank {
        $lifetimePoints = $user->lifetime_points ?? 0;
        $ranks = $this->loadRankStructureFromModel();
        
        // Find the highest rank the user qualifies for
        $qualifyingRanks = $ranks->filter(
            fn($rank) => $rank->points_required <= $lifetimePoints
        );
        
        return $qualifyingRanks->last() ?? $this->getDefaultRank();
    }

    public function getRankStructure(): array {
        if ($this->rankStructureCache !== null) {
            return $this->rankStructureCache;
        }

        $cacheKey = 'canna_rank_structure_dtos_v2';
        $cachedRanks = Cache::get($cacheKey);
        if (is_array($cachedRanks)) {
            $this->rankStructureCache = $cachedRanks;
            return $this->rankStructureCache;
        }

        // Fetch ranks from the Eloquent model instead of using defaults
        $eloquentRanks = $this->loadRankStructureFromModel();
        
        // Convert Eloquent models to DTOs
        $ranks = [];
        foreach ($eloquentRanks as $eloquentRank) {
            $ranks[] = new RankDTO(
                key: RankKey::fromString($eloquentRank->key),
                name: $eloquentRank->name,
                pointsRequired: Points::fromInt($eloquentRank->points_required),
                pointMultiplier: $eloquentRank->point_multiplier
            );
        }

        // Ensure ranks are unique and sorted correctly (DESC order by points required)
        $uniqueRanks = [];
        foreach ($ranks as $rank) {
            $uniqueRanks[(string)$rank->key] = $rank;
        }
        $ranks = array_values($uniqueRanks);
        usort($ranks, fn($a, $b) => $b->pointsRequired->toInt() <=> $a->pointsRequired->toInt());
        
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
                $defaultRank = new Rank();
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
    private function getDefaultRank(): ?Rank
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
        $defaultRank = new Rank();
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

        if ($newRank && $currentRankKey !== $newRank->key) {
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
     * Old method - kept for backward compatibility but deprecated
     * @deprecated Use determineRankForUser instead
     */
    public function getUserRank(\App\Domain\ValueObjects\UserId $userId): RankDTO {
        $user = User::find($userId->toInt());
        if (!$user) {
            // Return default rank if user not found
            $defaultRank = $this->getRankByKey('member');
            return $defaultRank ?: new RankDTO(
                key: RankKey::fromString('member'),
                name: 'Member',
                pointsRequired: Points::fromInt(0),
                pointMultiplier: 1.0
            );
        }
        
        $eloquentRank = $this->determineRankForUser($user);
        
        // Convert Eloquent model to DTO
        return new RankDTO(
            key: RankKey::fromString($eloquentRank->key),
            name: $eloquentRank->name,
            pointsRequired: Points::fromInt($eloquentRank->points_required),
            pointMultiplier: $eloquentRank->point_multiplier
        );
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