<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Models\User;
use App\Models\Achievement;
use App\Models\UserAchievement;
use App\Services\AchievementService;
use App\Services\RulesEngineService;
use App\Services\EconomyService;
use App\Jobs\UnlockAchievement;
use Illuminate\Support\Facades\Queue;

class AchievementServiceTest extends TestCase
{
    private AchievementService $achievementService;
    private RulesEngineService $rulesEngine;
    private EconomyService $economyService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->rulesEngine = $this->createMock(RulesEngineService::class);
        $this->economyService = $this->createMock(EconomyService::class);
        $this->achievementService = new AchievementService($this->rulesEngine, $this->economyService);
    }

    public function test_it_increments_progress_when_conditions_are_met_but_not_unlocked(): void
    {
        Queue::fake();

        // Create user and achievement
        $user = User::factory()->create();
        $achievement = Achievement::create([
            'achievement_key' => 'test-achievement-' . uniqid(),
            'title' => 'Test Achievement',
            'description' => 'A test achievement',
            'trigger_event' => 'ProductScanned',
            'trigger_count' => 5, // Need 5 triggers to unlock
            'is_active' => true,
        ]);

        // Mock rules engine to return true (conditions met)
        $this->rulesEngine->method('evaluate')
            ->willReturn(true);

        // Create user achievement with 3/5 progress
        UserAchievement::create([
            'user_id' => $user->id,
            'achievement_key' => $achievement->achievement_key,
            'trigger_count' => 3, // Currently at 3, will increment to 4
        ]);

        // Call evaluateEvent with an event that matches the achievement's trigger
        $this->achievementService->evaluateEvent($user, $achievement->trigger_event, []);

        // Check that progress was incremented (now at 4)
        $this->assertEquals(4, UserAchievement::where('user_id', $user->id)
            ->where('achievement_key', $achievement->achievement_key)
            ->first()->trigger_count);

        // Check that the unlock job was NOT dispatched (because we're at 4/5, not 5/5)
        Queue::assertNotPushed(UnlockAchievement::class);
    }

    public function test_it_dispatches_unlock_job_when_progress_reaches_trigger_count(): void
    {
        Queue::fake();

        // Create user and achievement
        $user = User::factory()->create();
        $achievement = Achievement::create([
            'achievement_key' => 'test-achievement-2-' . uniqid(),
            'title' => 'Test Achievement 2',
            'description' => 'A test achievement',
            'trigger_event' => 'ProductScanned',
            'trigger_count' => 5, // Need 5 triggers to unlock
            'is_active' => true,
        ]);

        // Mock rules engine to return true (conditions met)
        $this->rulesEngine->method('evaluate')
            ->willReturn(true);

        // Create user achievement with 4/5 progress
        UserAchievement::create([
            'user_id' => $user->id,
            'achievement_key' => $achievement->achievement_key,
            'trigger_count' => 4, // Currently at 4, will increment to 5 (unlocking)
        ]);

        // Call evaluateEvent with an event that matches the achievement's trigger
        $this->achievementService->evaluateEvent($user, $achievement->trigger_event, []);

        // Check that progress was incremented (now at 5)
        $this->assertEquals(5, UserAchievement::where('user_id', $user->id)
            ->where('achievement_key', $achievement->achievement_key)
            ->first()->trigger_count);

        // Check that the unlock job WAS dispatched
        Queue::assertPushed(UnlockAchievement::class, function ($job) use ($user, $achievement) {
            return $job->user->id === $user->id && $job->achievement->achievement_key === $achievement->achievement_key;
        });
    }

    public function test_it_does_nothing_if_achievement_is_already_unlocked(): void
    {
        Queue::fake();

        // Create user and achievement
        $user = User::factory()->create();
        $achievement = Achievement::create([
            'achievement_key' => 'test-achievement-3-' . uniqid(),
            'title' => 'Test Achievement 3',
            'description' => 'A test achievement',
            'trigger_event' => 'ProductScanned',
            'trigger_count' => 5,
            'is_active' => true,
        ]);

        // Mock rules engine to return true (but it shouldn't matter since achievement is already unlocked)
        $this->rulesEngine->method('evaluate')
            ->willReturn(true);

        // Create user achievement that's already unlocked
        UserAchievement::create([
            'user_id' => $user->id,
            'achievement_key' => $achievement->achievement_key,
            'trigger_count' => 5, // At max
            'unlocked_at' => now(), // Already unlocked
        ]);

        // Call evaluateEvent
        $this->achievementService->evaluateEvent($user, $achievement->trigger_event, []);

        // Check that no progress was incremented
        $userAchievement = UserAchievement::where('user_id', $user->id)
            ->where('achievement_key', $achievement->achievement_key)
            ->first();
        $this->assertEquals(5, $userAchievement->trigger_count);
        $this->assertNotNull($userAchievement->unlocked_at);

        // Check that the unlock job was NOT dispatched
        Queue::assertNotPushed(UnlockAchievement::class);
    }

    public function test_it_does_nothing_if_rules_engine_conditions_fail(): void
    {
        Queue::fake();

        // Create user and achievement
        $user = User::factory()->create();
        $achievement = Achievement::create([
            'achievement_key' => 'test-achievement-4-' . uniqid(),
            'title' => 'Test Achievement 4',
            'description' => 'A test achievement',
            'trigger_event' => 'ProductScanned',
            'trigger_count' => 5,
            'is_active' => true,
        ]);

        // Mock rules engine to return false (conditions not met)
        $this->rulesEngine->method('evaluate')
            ->willReturn(false);

        // Create user achievement with 3/5 progress
        UserAchievement::create([
            'user_id' => $user->id,
            'achievement_key' => $achievement->achievement_key,
            'trigger_count' => 3, // Currently at 3
        ]);

        // Call evaluateEvent
        $this->achievementService->evaluateEvent($user, $achievement->trigger_event, []);

        // Check that progress was NOT incremented
        $this->assertEquals(3, UserAchievement::where('user_id', $user->id)
            ->where('achievement_key', $achievement->achievement_key)
            ->first()->trigger_count);

        // Check that the unlock job was NOT dispatched
        Queue::assertNotPushed(UnlockAchievement::class);
    }
}