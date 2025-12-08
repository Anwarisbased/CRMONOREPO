<?php

namespace App\Listeners;

use App\Events\PointsToBeGranted;
use App\Models\TenantUser;

class PointsToBeGrantedListener
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
    }

    /**
     * Handle the event.
     */
    public function handle(PointsToBeGranted $event): void
    {
        $payload = $event->payload;

        if (isset($payload['user_id'], $payload['points'], $payload['description'])) {
            $user = TenantUser::find($payload['user_id']);
            if ($user) {
                $user->grantPoints((int) $payload['points'], (string) $payload['description']);
            }
        }
    }
}
