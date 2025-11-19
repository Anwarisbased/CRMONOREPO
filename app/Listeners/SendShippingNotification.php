<?php

namespace App\Listeners;

use App\Events\OrderStatusChanged;
use App\Notifications\OrderShippedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use App\Enums\OrderStatus;

class SendShippingNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(OrderStatusChanged $event): void
    {
        // Check if the new status is shipped and send notification if so
        if ($event->newStatus === OrderStatus::SHIPPED) {
            $event->order->user->notify(new OrderShippedNotification($event->order));
        }
    }
}