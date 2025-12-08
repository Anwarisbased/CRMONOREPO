<?php

namespace App\Jobs;

use App\Events\AchievementUnlocked;
use App\Models\Achievement;
use App\Models\User;
use App\Models\UserAchievement;
use App\Notifications\AchievementUnlockedNotification;
use App\Services\EconomyService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class UnlockAchievement implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public User $user;

    public Achievement $achievement;

    public function __construct(User $user, Achievement $achievement)
    {
        $this->user = $user;
        $this->achievement = $achievement;
    }

    public function handle(EconomyService $economyService): void
    {
        // Find the user achievement record
        $userAchievement = UserAchievement::where('user_id', $this->user->id)
            ->where('achievement_key', $this->achievement->achievement_key)
            ->first();

        if (! $userAchievement) {
            // This shouldn't happen if called properly, but handle gracefully
            return;
        }

        // Mark as unlocked if not already
        if (! $userAchievement->unlocked_at) {
            $userAchievement->update(['unlocked_at' => now()]);
        }

        // Grant points if there are any to grant
        if ($this->achievement->points_reward > 0) {
            $economyService->grantPoints(
                $this->user,
                $this->achievement->points_reward,
                "Achievement: {$this->achievement->title}"
            );
        }

        // Notify the user
        $this->user->notify(new AchievementUnlockedNotification($this->achievement));

        // Dispatch event
        AchievementUnlocked::dispatch($this->user, $this->achievement);
    }
}
