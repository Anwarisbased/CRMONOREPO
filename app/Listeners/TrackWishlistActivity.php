<?php

namespace App\Listeners;

use App\Events\WishlistUpdated;
use App\Services\CDPService;
use App\Domain\ValueObjects\UserId;
use Illuminate\Contracts\Queue\ShouldQueue;

class TrackWishlistActivity implements ShouldQueue
{
    public function __construct(private CDPService $cdpService) {}

    public function handle(WishlistUpdated $event): void
    {
        $eventName = $event->action === 'added' ? 'wishlist_added' : 'wishlist_removed';

        // Prepare rich properties for Customer.io segmentation
        $properties = [
            'product_id' => $event->product->id,
            'product_name' => $event->product->name,
            'category' => $event->context['category'] ?? null,
            'variant_name' => $event->context['variant_name'] ?? null,
            'points_cost' => $event->context['points_cost'] ?? 0,
            // Helpful for "Can they afford it?" segmentation:
            'user_can_afford' => $event->user->points_balance >= ($event->context['points_cost'] ?? 0)
        ];

        $this->cdpService->track(
            UserId::fromInt($event->user->id),
            $eventName,
            $properties
        );
    }
}