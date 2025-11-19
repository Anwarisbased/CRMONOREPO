<?php

namespace App\Listeners;

use App\Events\UserPointsGranted;
use App\Events\UserRankChanged;
use App\Events\RewardRedeemed;
use App\Events\AchievementUnlocked;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Cache;

class ClearDashboardCacheListener implements ShouldQueue
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event to clear dashboard cache.
     */
    public function handle($event): void
    {
        // Extract the user object from the event
        $user = $this->getUserFromEvent($event);
        
        if ($user) {
            // Clear the user-specific cache key
            Cache::forget("dashboard:user:{$user->id}");
        }
    }
    
    /**
     * Extract user from different types of events
     */
    private function getUserFromEvent($event): ?\App\Models\User
    {
        if ($event instanceof UserPointsGranted) {
            return $event->user;
        }
        
        if ($event instanceof UserRankChanged) {
            return $event->user;
        }
        
        if ($event instanceof RewardRedeemed) {
            return $event->user;
        }
        
        if ($event instanceof AchievementUnlocked) {
            return $event->user;
        }
        
        return null;
    }
}