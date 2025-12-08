<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\UserService;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Most services will use Laravel's automatic dependency injection
        // Only register services that need special handling

        $this->app->singleton(UserService::class, function ($app) {
            return new UserService(
                $app->make(\App\Repositories\RegistrationTokenRepository::class),
                $app->make(\App\Services\AddressService::class),
                $app->make(\App\Services\ScanService::class)
            );
        });

        // DataCachingService and EconomyService have been purged
        // Their functionality has been moved to TenantUser model via HasPoints trait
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