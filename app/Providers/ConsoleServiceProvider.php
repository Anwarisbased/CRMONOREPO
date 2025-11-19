<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schedule;

class ConsoleServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Schedule the backup command to run daily
        Schedule::command('backup:run')->daily()->at('02:00')->name('backup');
        
        // Schedule cleanup of old backups
        Schedule::command('backup:clean')->daily()->at('03:00')->name('backup_clean');
        
        // Schedule any custom business logic jobs
        // Example: Schedule birthday rewards
        // Schedule::command('app:grant-birthday-rewards')->daily()->at('09:00')->name('birthday_rewards');
        
        // Health check ping (optional but recommended)
        // Schedule::command('health:check')->everyFiveMinutes()->name('health_check');
    }
}