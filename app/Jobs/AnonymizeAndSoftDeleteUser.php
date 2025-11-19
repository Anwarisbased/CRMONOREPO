<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AnonymizeAndSoftDeleteUser implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(public int $userId)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Use `withTrashed` to ensure we can find the user even if the job fails and retries
        $user = User::withTrashed()->find($this->userId);

        if (!$user) {
            Log::warning("Attempted to delete non-existent user with ID: {$this->userId}");
            return;
        }
        
        // Prevent re-running on an already deleted user
        if ($user->deleted_at) {
            Log::info("User with ID: {$this->userId} has already been soft-deleted. Skipping job.");
            return;
        }

        DB::transaction(function () use ($user) {
            $anonymizedEmail = $user->id . '_' . time() . '@deleted.user';
            
            // 1. Anonymize the `users` table
            $user->forceFill([ // Use forceFill to bypass mass assignment protection
                'name' => 'Deleted User',
                'first_name' => 'Deleted',
                'last_name' => 'User',
                'email' => $anonymizedEmail,
                'email_verified_at' => null,
                'phone_number' => null,
                'date_of_birth' => null,
                'password' => bcrypt(Str::random(60)), // Invalidate password
                'remember_token' => null,
                'is_admin' => false,
                'shipping_first_name' => null,
                'shipping_last_name' => null,
                'shipping_address_1' => null,
                'shipping_address_2' => null,
                'shipping_city' => null,
                'shipping_state' => null,
                'shipping_postcode' => null,
                'shipping_country' => null,
                'meta' => [], // Clear all meta
            ])->save();

            // 2. Anonymize associated `orders`
            DB::table('orders')
                ->where('user_id', $user->id)
                ->update([
                    'shipping_first_name' => 'Deleted',
                    'shipping_last_name' => 'User',
                    'shipping_address_1' => null,
                    'shipping_address_2' => null,
                    'shipping_city' => null,
                    'shipping_state' => null,
                    'shipping_postcode' => null,
                    'shipping_country' => null,
                    'shipping_phone' => null,
                ]);

            // 3. Delete related data that is purely personal and has no analytical value
            DB::table('notifications')->where('notifiable_id', $user->id)->where('notifiable_type', User::class)->delete();
            DB::table('notification_preferences')->where('user_id', $user->id)->delete();
            DB::table('personal_access_tokens')->where('tokenable_id', $user->id)->where('tokenable_type', User::class)->delete();

            // 4. Soft delete the user record itself
            $user->delete();

            Log::info("Successfully anonymized and soft-deleted user with ID: {$user->id}");
        });
    }
}
