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
            \App\Listeners\AssignReferralCodeListener::class,
            \App\Listeners\TrackUserRegistrationListener::class,
        ],
        \App\Events\FirstProductScanned::class => [
            \App\Listeners\AchievementListener::class,
        ],
        \App\Events\StandardProductScanned::class => [
            \App\Listeners\AchievementListener::class,
        ],
        \App\Events\RewardRedeemed::class => [
            \App\Listeners\LogUserActionListener::class,
            \App\Listeners\SendOrderConfirmationEmail::class,
            \App\Listeners\AchievementListener::class,
            \App\Listeners\ClearDashboardCacheListener::class,
            \App\Listeners\TrackWishlistActivity::class,
        ],
        \App\Events\OrderStatusChanged::class => [
            \App\Listeners\SendShippingNotification::class,
        ],
        \App\Events\UserPointsGranted::class => [
            \App\Listeners\CheckForRankUpdateListener::class,
            \App\Listeners\ClearDashboardCacheListener::class,
        ],
        \App\Events\UserRankChanged::class => [
            \App\Listeners\UpdateUserRankBenefits::class,
            \App\Listeners\AchievementListener::class,
            \App\Listeners\ClearDashboardCacheListener::class,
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
        return false;
    }
}
