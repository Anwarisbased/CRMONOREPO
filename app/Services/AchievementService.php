<?php

namespace App\Services;

use App\Jobs\UnlockAchievement;
use App\Models\Achievement;
use App\Models\User;
use App\Models\UserAchievement;

class AchievementService
{
    /**
     * Evaluate an event to see if it triggers any achievements for the user
     */
    public function evaluateEvent(User $user, string $eventName, array $context): void
    {
        \Log::info('AchievementService.evaluateEvent called', [
            'user_id' => $user->id,
            'event_name' => $eventName,
            'context' => $context,
        ]);

        // Add the user to context for consistency
        $context['user'] = $user;

        // Find all active achievements that are triggered by this event (with caching)
        $cacheKey = "achievements_by_event_{$eventName}";
        $achievements = cache()->remember($cacheKey, 300, function () use ($eventName) { // Cache for 5 minutes
            return Achievement::where('trigger_event', $eventName)
                ->where('is_active', true)
                ->get();
        });

        \Log::info('Found achievements for event', [
            'count' => $achievements->count(),
            'event_name' => $eventName,
        ]);

        foreach ($achievements as $achievement) {
            \Log::info('Processing achievement', [
                'achievement_key' => $achievement->achievement_key,
                'trigger_event' => $achievement->trigger_event,
            ]);

            // Check if the user already has this achievement unlocked
            $userAchievement = UserAchievement::where('user_id', $user->id)
                ->where('achievement_key', $achievement->achievement_key)
                ->first();

            // If already unlocked, skip
            if ($userAchievement && $userAchievement->unlocked_at) {
                \Log::info('Skipping - already unlocked', [
                    'achievement_key' => $achievement->achievement_key,
                    'user_id' => $user->id,
                ]);

                continue;
            }

            // If no user achievement record exists, create one
            if (! $userAchievement) {
                \Log::info('Creating new user achievement record', [
                    'achievement_key' => $achievement->achievement_key,
                    'user_id' => $user->id,
                ]);
                $userAchievement = UserAchievement::create([
                    'user_id' => $user->id,
                    'achievement_key' => $achievement->achievement_key,
                    'trigger_count' => 0,
                ]);
            }

            // Check if conditions are met using the rules engine
            \Log::info('Checking conditions', [
                'trigger_event' => $achievement->trigger_event,
                'context' => $context,
            ]);

            // Instead of using the old evaluate method, we'll use the new RulesEngineService
            // to process a rule that represents the achievement's conditions
            $isConditionMet = $this->evaluateAchievementConditions($achievement, $context);

            if (! $isConditionMet) {
                \Log::info('Conditions not met, skipping', [
                    'achievement_key' => $achievement->achievement_key,
                    'user_id' => $user->id,
                ]);

                continue; // Conditions not met, skip to next achievement
            }

            // Increment progress
            \Log::info('Incrementing progress', [
                'achievement_key' => $achievement->achievement_key,
                'user_id' => $user->id,
                'before' => $userAchievement->trigger_count,
            ]);

            $userAchievement->increment('trigger_count');
            $userAchievement->refresh(); // Refresh to get the updated value

            // Check if this increment caused the achievement to be unlocked
            if ($userAchievement->trigger_count >= $achievement->trigger_count) {
                // Only dispatch if not already unlocked (prevents race condition)
                if (is_null($userAchievement->unlocked_at)) {
                    \Log::info('Achievement unlocked, dispatching job', [
                        'achievement_key' => $achievement->achievement_key,
                        'user_id' => $user->id,
                        'trigger_count' => $userAchievement->trigger_count,
                    ]);
                    // Dispatch job to handle unlocking
                    UnlockAchievement::dispatch($user, $achievement);
                } else {
                    \Log::info('Achievement already unlocked, skipping dispatch', [
                        'achievement_key' => $achievement->achievement_key,
                        'user_id' => $user->id,
                    ]);
                }
            } else {
                \Log::info('Achievement not yet unlocked', [
                    'achievement_key' => $achievement->achievement_key,
                    'user_id' => $user->id,
                    'current_count' => $userAchievement->trigger_count,
                    'target_count' => $achievement->trigger_count,
                ]);
            }
        }
    }

    /**
     * Evaluate achievement conditions using the rules engine
     */
    private function evaluateAchievementConditions(Achievement $achievement, array $context): bool
    {
        // Use the existing meetsConditions method in the Achievement model
        // which will handle both legacy and new rule implementations
        return $achievement->meetsConditions($context);
    }

    /**
     * Calculate overall achievement completion percentage for a user
     */
    public function getCompletionPercentage(User $user): float
    {
        $totalAchievements = Achievement::where('is_active', true)->count();
        $userAchievements = $user->unlockedAchievements()->count();

        if ($totalAchievements === 0) {
            return 0.0;
        }

        return ($userAchievements / $totalAchievements) * 100;
    }
}
