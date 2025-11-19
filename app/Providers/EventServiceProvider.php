<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        \App\Events\UserCreated::class => [
            \App\Listeners\HandleNewUserReferralListener::class,
        ],
        \App\Events\FirstProductScanned::class => [
            \App\Listeners\ProcessReferralConversionListener::class,
            \App\Listeners\FirstScanBonusListener::class,
            \App\Listeners\AchievementListener::class,
        ],
        \App\Events\StandardProductScanned::class => [
            \App\Listeners\StandardScanListener::class,
            \App\Listeners\AchievementListener::class,
        ],
        \App\Events\RewardRedeemed::class => [
            \App\Listeners\AchievementListener::class,
            \App\Listeners\SendOrderConfirmationEmail::class,
            \App\Listeners\ClearDashboardCacheListener::class,
        ],
        \App\Events\OrderStatusChanged::class => [
            \App\Listeners\SendShippingNotification::class,
        ],
        \App\Events\PointsToBeGranted::class => [
            \App\Listeners\PointsToBeGrantedListener::class,
        ],
        \App\Events\UserPointsGranted::class => [
            \App\Listeners\CheckForRankUpdateListener::class,
            \App\Listeners\ClearDashboardCacheListener::class,
        ],
        \App\Events\ReferralInviteeSignedUp::class => [
            // Add listeners if needed
        ],
        \App\Events\ReferralConverted::class => [
            \App\Listeners\AchievementListener::class,
        ],
        \App\Events\ReferralBonusAwarded::class => [
            // Add listeners if needed
        ],
        \App\Events\UserRankChanged::class => [
            \App\Listeners\AchievementListener::class,
            \App\Listeners\ClearDashboardCacheListener::class,
        ],
        \App\Events\AchievementUnlocked::class => [
            \App\Listeners\ClearDashboardCacheListener::class,
        ],
        \App\Events\WishlistUpdated::class => [
            \App\Listeners\TrackWishlistActivity::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return true;
    }
}
