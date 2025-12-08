<?php

namespace App\Observers;

use App\Events\UserCreated;
use App\Models\User;
use Illuminate\Support\Facades\Event;

class UserObserver
{
    /**
     * Handle the User "created" event.
     * 
     * NOTE: Disabled to prevent double-firing of UserCreated event.
     * The event is already dispatched by:
     * 1. User model boot() method for basic user creation
     * 2. UserService for registration with proper referral context
     */
    public function created(User $user): void
    {
        // Disabled - event is handled elsewhere with proper context
    }

    /**
     * Handle the User "updated" event.
     * 
     * NOTE: Disabled to prevent unnecessary event dispatches.
     * Referral codes are generated during user creation, not on update.
     */
    public function updated(User $user): void
    {
        // Disabled - referral codes handled during creation
    }

    /**
     * Handle the User "deleted" event.
     */
    public function deleted(User $user): void
    {
        //
    }

    /**
     * Handle the User "restored" event.
     */
    public function restored(User $user): void
    {
        //
    }

    /**
     * Handle the User "forceDeleted" event.
     */
    public function forceDeleted(User $user): void
    {
        //
    }
}