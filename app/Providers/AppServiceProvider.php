<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\EconomyService;
use App\Services\UserService;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Most services will use Laravel's automatic dependency injection
        // Only register services that need special handling

        // Register services that have complex constructors
        $this->app->singleton(EconomyService::class, function ($app) {
            return new EconomyService(
                $app->make(\App\Services\RankService::class),
                $app->make(\App\Services\ContextBuilderService::class),
                $app->make(\App\Services\ActionLogService::class)
            );
        });

        $this->app->singleton(UserService::class, function ($app) {
            return new UserService(
                [], // Empty policy_map for now
                $app->make(\App\Services\RankService::class),
                $app->make(\App\Services\DataCachingService::class),
                $app->make(\App\Services\CDPService::class),
                $app->make(\App\Services\ReferralService::class),
                $app->make(\App\Settings\GeneralSettings::class),
                $app->make(\App\Services\ActionLogService::class),
                $app->make(\App\Repositories\RegistrationTokenRepository::class),
                $app->make(\App\Services\EconomyService::class),
                $app->make(\App\Services\AddressService::class)
            );
        });

        // DataCachingService can be auto-resolved by Laravel's container
    }

    public function boot(): void
    {
        // Event listeners are registered via EventServiceProvider
        // This approach uses Laravel's native event system

        // Horizon Authorization (only if Horizon is installed)
        if (class_exists(\Laravel\Horizon\Horizon::class)) {
            \Laravel\Horizon\Horizon::auth(function ($request) {
                // Only allow admin users to access Horizon
                return optional($request->user())->is_admin === true;
            });
        }
    }
}