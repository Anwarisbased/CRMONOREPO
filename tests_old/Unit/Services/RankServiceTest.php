<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Models\Rank;
use App\Models\User;
use App\Services\RankService;
use App\Repositories\UserRepository;
use App\Events\UserRankChanged;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Mockery;

class RankServiceTest extends TestCase
{
    private UserRepository $userRepository;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->userRepository = Mockery::mock(UserRepository::class);
    }

    public function test_determine_rank_for_user_selects_correct_tier(): void
    {
        // Create ranks
        $memberRank = new Rank();
        $memberRank->key = 'member';
        $memberRank->name = 'Member';
        $memberRank->points_required = 0;
        $memberRank->point_multiplier = 1.0;
        
        $silverRank = new Rank();
        $silverRank->key = 'silver';
        $silverRank->name = 'Silver';
        $silverRank->points_required = 1000;
        $silverRank->point_multiplier = 1.2;
        
        $goldRank = new Rank();
        $goldRank->key = 'gold';
        $goldRank->name = 'Gold';
        $goldRank->points_required = 5000;
        $goldRank->point_multiplier = 1.5;
        
        $rankService = Mockery::mock(RankService::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $rankService->__construct($this->userRepository); // Initialize with dependency
        $rankService
            ->shouldReceive('loadRankStructureFromModel')
            ->andReturn(collect([$memberRank, $silverRank, $goldRank]));
        
        // Create a user with 5000 lifetime points
        $user = Mockery::mock(User::class);
        $user->shouldReceive('getAttribute')
            ->with('lifetime_points')
            ->andReturn(5000);
        $user->shouldReceive('getAttribute')
            ->with('current_rank_key')
            ->andReturn('silver');
        $user->shouldReceive('offsetExists')
            ->with('lifetime_points')
            ->andReturn(true);
        
        // Test that the correct rank is determined
        $result = $rankService->determineRankForUser($user);
        
        $this->assertEquals('gold', $result->key);
        $this->assertEquals(5000, $result->points_required);
    }

    public function test_recalculate_and_apply_rank_dispatches_event_on_promotion(): void
    {
        // Prevent actual dispatch of queue jobs during the test
        Event::fake();
        \Illuminate\Support\Facades\Queue::fake();
        
        // Create ranks
        $silverRank = new Rank();
        $silverRank->key = 'silver';
        $silverRank->name = 'Silver';
        $silverRank->points_required = 1000;
        $silverRank->point_multiplier = 1.2;
        
        $goldRank = new Rank();
        $goldRank->key = 'gold';
        $goldRank->name = 'Gold';
        $goldRank->points_required = 5000;
        $goldRank->point_multiplier = 1.5;
        
        $user = Mockery::mock(User::class);
        $user->shouldReceive('update')
            ->with(['current_rank_key' => 'gold'])
            ->once();
        
        $user->shouldReceive('getAttribute')
            ->with('id')
            ->andReturn(1);
        $user->shouldReceive('getAttribute')
            ->with('current_rank_key')
            ->andReturn('silver');
        $user->shouldReceive('getAttribute')
            ->with('lifetime_points')
            ->andReturn(5000);
        $user->shouldReceive('offsetExists')
            ->with('lifetime_points')
            ->andReturn(true);
        $user->shouldReceive('getQueueableId')
            ->andReturn(1);
        $user->shouldReceive('getQueueableRelationships')
            ->andReturn([]);
        $user->shouldReceive('getQueueableClass')
            ->andReturn(User::class);
        $user->shouldReceive('getQueueableRelations')
            ->andReturn([]);
        
        $rankService = Mockery::mock(RankService::class)->makePartial();
        $rankService->__construct($this->userRepository); // Initialize with dependency
        $rankService
            ->shouldReceive('determineRankForUser')
            ->andReturn($goldRank);
        
        // Test that the rank is recalculated and applied
        $rankService->recalculateAndApplyRank($user);
        
        Event::assertDispatched(UserRankChanged::class);
    }

    public function test_recalculate_and_apply_rank_does_nothing_if_rank_is_unchanged(): void
    {
        // Prevent actual dispatch of queue jobs during the test
        Event::fake();
        \Illuminate\Support\Facades\Queue::fake();
        
        // Create a rank
        $silverRank = new Rank();
        $silverRank->key = 'silver';
        $silverRank->name = 'Silver';
        $silverRank->points_required = 1000;
        $silverRank->point_multiplier = 1.2;
        
        $user = Mockery::mock(User::class);
        $user->shouldReceive('update')->never();
        
        $user->shouldReceive('getAttribute')
            ->with('id')
            ->andReturn(1);
        $user->shouldReceive('getAttribute')
            ->with('current_rank_key')
            ->andReturn('silver');
        $user->shouldReceive('getAttribute')
            ->with('lifetime_points')
            ->andReturn(1500);
        $user->shouldReceive('offsetExists')
            ->with('lifetime_points')
            ->andReturn(true);
        $user->shouldReceive('getQueueableId')
            ->andReturn(1);
        $user->shouldReceive('getQueueableRelationships')
            ->andReturn([]);
        $user->shouldReceive('getQueueableClass')
            ->andReturn(User::class);
        $user->shouldReceive('getQueueableRelations')
            ->andReturn([]);
        
        $rankService = Mockery::mock(RankService::class)->makePartial();
        $rankService->__construct($this->userRepository); // Initialize with dependency
        $rankService
            ->shouldReceive('determineRankForUser')
            ->andReturn($silverRank);
        
        // Test that the rank is recalculated but not changed
        $rankService->recalculateAndApplyRank($user);
        
        Event::assertNotDispatched(UserRankChanged::class);
    }
}