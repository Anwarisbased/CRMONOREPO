<?php

namespace App\Services;

use App\Models\RuleAction;
use App\Jobs\UnlockAchievement;
use Illuminate\Support\Facades\Queue;

class RuleActionService
{
    public function __construct(
        private EconomyService $economyService
    ) {
    }

    /**
     * Execute a rule action with the given context
     */
    public function execute(RuleAction $action, array $context): void
    {
        switch ($action->action) {
            case 'grant_points':
                $this->executeGrantPoints($action, $context);
                break;
            case 'unlock_achievement':
                $this->executeUnlockAchievement($action, $context);
                break;
            case 'apply_temp_multiplier':
                $this->executeApplyTempMultiplier($action, $context);
                break;
            // Add more cases as needed
            default:
                // Log unknown action types
                \Log::warning("Unknown rule action: {$action->action}");
                break;
        }
    }

    /**
     * Execute grant points action
     */
    private function executeGrantPoints(RuleAction $action, array $context): void
    {
        $parameters = $action->parameters ?? [];
        $points = $parameters['amount'] ?? 0;
        $description = $parameters['description'] ?? 'Rule Engine Bonus';
        
        // Get user from context
        $user = $context['user'] ?? null;
        
        if (!$user || $points <= 0) {
            return;
        }
        
        // Grant points to user
        $this->economyService->grantPoints($user, $points, $description);
    }

    /**
     * Execute unlock achievement action
     */
    private function executeUnlockAchievement(RuleAction $action, array $context): void
    {
        $parameters = $action->parameters ?? [];
        $achievementKey = $parameters['achievement_key'] ?? null;
        
        // Get user from context
        $user = $context['user'] ?? null;
        
        if (!$user || !$achievementKey) {
            return;
        }
        
        // Dispatch a job to unlock the achievement
        UnlockAchievement::dispatch($user, $achievementKey);
    }

    /**
     * Execute apply temporary multiplier action
     */
    private function executeApplyTempMultiplier(RuleAction $action, array $context): void
    {
        $parameters = $action->parameters ?? [];
        $multiplier = $parameters['multiplier'] ?? 1;
        $duration = $parameters['duration_seconds'] ?? 3600; // Default to 1 hour
        
        // Get user from context
        $user = $context['user'] ?? null;
        
        if (!$user || $multiplier <= 0) {
            return;
        }
        
        // Store the temporary multiplier in Redis with TTL
        \Cache::put("temp_multiplier_{$user->id}", $multiplier, $duration);
    }
}