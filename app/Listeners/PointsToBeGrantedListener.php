<?php

namespace App\Listeners;

use App\Events\PointsToBeGranted;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class PointsToBeGrantedListener
{
    private \App\Services\EconomyService $economyService;

    /**
     * Create the event listener.
     */
    public function __construct(\App\Services\EconomyService $economyService)
    {
        $this->economyService = $economyService;
    }

    /**
     * Handle the event.
     */
    public function handle(PointsToBeGranted $event): void
    {
        $payload = $event->payload;
        
        if (isset($payload['user_id'], $payload['points'], $payload['description'])) {
            $user = User::find($payload['user_id']);
            if ($user) {
                $this->economyService->grantPoints($user, (int) $payload['points'], (string) $payload['description']);
            }
        }
    }
}
