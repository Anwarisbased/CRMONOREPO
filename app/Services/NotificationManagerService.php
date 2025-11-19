<?php

namespace App\Services;

use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Support\Collection;

class NotificationManagerService
{
    /**
     * Defines all available notification types in the application
     * 
     * @return array
     */
    public function getAvailableNotificationTypes(): array
    {
        return [
            'order_updates',
            'promotions',
            'achievements',
            'referrals',
            'account_security',
            'system_notifications'
        ];
    }

    /**
     * Get notification preferences for a user
     * 
     * @param User $user
     * @return Collection
     */
    public function getPreferencesForUser(User $user): Collection
    {
        // Fetch all available notification types
        $availableTypes = collect($this->getAvailableNotificationTypes());

        // Fetch the user's saved preferences from the database
        $userPreferences = $user->notificationPreferences->keyBy('type');

        // Merge with defaults - if a user hasn't set a preference for a type, use default values
        $mergedPreferences = $availableTypes->map(function ($type) use ($userPreferences) {
            $preference = $userPreferences->get($type);
            
            return [
                'type' => $type,
                'email_enabled' => $preference ? $preference->email_enabled : true,
                'push_enabled' => $preference ? $preference->push_enabled : true,
            ];
        });

        return $mergedPreferences;
    }

    /**
     * Update notification preferences for a user
     * 
     * @param User $user
     * @param array $updates
     * @return void
     */
    public function updatePreferencesForUser(User $user, array $updates): void
    {
        foreach ($updates as $update) {
            if (!isset($update['type'])) {
                continue;
            }

            NotificationPreference::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'type' => $update['type'],
                ],
                [
                    'email_enabled' => $update['email_enabled'] ?? true,
                    'push_enabled' => $update['push_enabled'] ?? true,
                ]
            );
        }
    }
}