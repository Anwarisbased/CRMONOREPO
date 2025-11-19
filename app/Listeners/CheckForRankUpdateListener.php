<?php

namespace App\Listeners;

use App\Events\UserPointsGranted;
use App\Services\RankService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class CheckForRankUpdateListener implements ShouldQueue
{
    use InteractsWithQueue;

    private RankService $rankService;

    /**
     * Create the event listener.
     */
    public function __construct(RankService $rankService)
    {
        $this->rankService = $rankService;
    }

    /**
     * Handle the event.
     */
    public function handle(UserPointsGranted $event): void
    {
        $this->rankService->recalculateAndApplyRank($event->user);
    }
}