<?php

namespace App\Listeners;

use App\Events\StandardProductScanned;
use App\Services\EconomyService;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Class StandardScanListener
 *
 * This listener is now a no-op for points granting since ScanService handles it synchronously.
 * Retained for potential future non-economy logic or backward compatibility.
 */
class StandardScanListener
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        // No dependencies needed since this listener is now a no-op for economy actions
    }

    /**
     * Handle the event.
     */
    public function handle(StandardProductScanned $event): void
    {
        // This listener is now a no-op for points granting since ScanService handles it synchronously.
        // The event is still dispatched to maintain compatibility with other listeners that depend on it.
        // Only retain non-economy logic here if needed in the future.
    }
}
