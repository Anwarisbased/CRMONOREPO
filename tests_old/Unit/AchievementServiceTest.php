<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\User;
use App\Models\Achievement;
use App\Models\UserAchievement;
use App\Services\AchievementService;
use App\Services\RulesEngineService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

class AchievementServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $achievementService;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Use the real services instead of mocking them
        $this->achievementService = new AchievementService(new RulesEngineService(), app(\App\Services\EconomyService::class));
    }
}