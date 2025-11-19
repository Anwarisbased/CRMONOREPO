<?php

namespace Tests\Unit\Services;

use App\Models\RuleAction;
use App\Services\EconomyService;
use App\Services\RuleActionService;
use Illuminate\Support\Facades\Queue;
use App\Jobs\UnlockAchievement;
use Tests\TestCase;
use Mockery as m;

class RuleActionServiceTest extends TestCase
{
    private RuleActionService $actionService;
    private EconomyService $economyService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->economyService = m::mock(EconomyService::class);
        $this->actionService = new RuleActionService($this->economyService);
    }

    protected function tearDown(): void
    {
        m::close();
        parent::tearDown();
    }

    public function test_it_calls_economy_service_for_grant_points_action(): void
    {
        $user = \App\Models\User::factory()->make(['id' => 1]);
        $context = ['user' => $user];
        
        $action = new RuleAction([
            'action' => 'grant_points',
            'parameters' => [
                'amount' => 100,
                'description' => 'Rule Engine Bonus'
            ]
        ]);
        
        $this->economyService
            ->shouldReceive('grantPoints')
            ->with($user, 100, 'Rule Engine Bonus')
            ->once();
        
        $this->actionService->execute($action, $context);
    }

    public function test_it_dispatches_unlock_achievement_job(): void
    {
        Queue::fake();
        
        $user = \App\Models\User::factory()->make(['id' => 1]);
        $context = ['user' => $user];
        
        $action = new RuleAction([
            'action' => 'unlock_achievement',
            'parameters' => [
                'achievement_key' => 'first_scan'
            ]
        ]);
        
        $this->actionService->execute($action, $context);
        
        Queue::assertPushed(UnlockAchievement::class, function ($job) use ($user) {
            return $job->user->id === $user->id && $job->achievementKey === 'first_scan';
        });
    }
}