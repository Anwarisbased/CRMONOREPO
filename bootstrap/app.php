<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Laravel\Horizon\HorizonServiceProvider;
use App\Providers\ConsoleServiceProvider;

use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withProviders([
        // Include HorizonServiceProvider if Horizon is installed
        ...(! class_exists('Laravel\Horizon\HorizonServiceProvider') ? [] : [
            HorizonServiceProvider::class,
        ]),
        // Include ConsoleServiceProvider for scheduled commands
        ConsoleServiceProvider::class,
    ])
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/tenant.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withSchedule(function (\Illuminate\Console\Scheduling\Schedule $schedule): void {
        // Schedule the backup command to run daily
        $schedule->command('backup:run')->daily()->at('02:00')->name('backup');
        
        // Schedule cleanup of old backups
        $schedule->command('backup:clean')->daily()->at('03:00')->name('backup_clean');
        
        // Schedule the Laravel command to run every minute (for scheduled tasks)
        $schedule->command('schedule:run')->everyMinute()->withoutOverlapping();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Report all exceptions for debugging
        $exceptions->report(function (\Throwable $e) {
            // Log the exception for debugging using the error_log function as a fallback
            error_log('API Exception: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            
            // Send to Sentry if configured
            if (class_exists(\Sentry\Laravel\Integration::class)) {
                \Sentry\Laravel\Integration::captureUnhandledException($e);
            }
        });
        
        // Render specific responses for API requests
        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => $e->errors()
                ], $e->status);
            }
        });
        
        $exceptions->render(function (\Throwable $e, $request) {
            if ($request->is('api/*')) {
                // For authentication failures, return 401
                if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                    return response()->json([
                        'message' => 'Unauthenticated.'
                    ], 401);
                }
                
                // For authorization failures, return 403
                if ($e instanceof \Illuminate\Auth\Access\AuthorizationException) {
                    return response()->json([
                        'message' => $e->getMessage()
                    ], 403);
                }
                
                // For validation failures with specific codes (like insufficient points), 
                // return appropriate status
                if ($e->getMessage() === 'Insufficient points.') {
                    return response()->json([
                        'message' => $e->getMessage()
                    ], 402); // 402 Payment Required
                }
                
                // For API requests, return JSON response for other exceptions
                return response()->json([
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => $e->getTraceAsString()
                ], 500);
            }
        });
    })->create();
