<?php

namespace App\Listeners;

use App\Services\ActionLogService;
use Illuminate\Contracts\Queue\ShouldQueue;

class LogUserActionListener implements ShouldQueue
{
    public function __construct(private ActionLogService $actionLogService) {}
    
    public function handle($event): void
    {
        if ($event instanceof \App\Events\RewardRedeemed) {
            $this->actionLogService->record(
                $event->user->id,
                'redeem',
                $event->order->id,
                [
                    'points_change' => -$event->order->points_cost,
                    'description' => 'Redeemed reward',
                    'order_number' => $event->order->order_number
                ]
            );
        }
    }
}