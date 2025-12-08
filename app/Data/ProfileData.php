<?php

namespace App\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class ProfileData extends Data
{
    public function __construct(
        #[MapName('first_name')]
        public ?string $firstName = null,
        #[MapName('last_name')]
        public ?string $lastName = null,
        #[MapName('phone_number')]
        public ?string $phoneNumber = null,
        #[MapName('referral_code')]
        public ?string $referralCode = null,
        #[MapName('shipping_address')]
        public ?array $shippingAddress = null,
        #[MapName('unlocked_achievement_keys')]
        public array $unlockedAchievementKeys = [],
        public ?array $customFields = null,
    ) {}

    /**
     * Create from User model
     */
    public static function fromModel(\App\Models\User $user): self
    {
        try {
            // Eager load relationships if they aren't already loaded
            $user->loadMissing(['defaultAddress']);

            $defaultAddress = $user->defaultAddress;

            $shippingAddress = null;
            if ($defaultAddress) {
                $shippingAddress = [
                    'first_name' => $defaultAddress->first_name,
                    'last_name' => $defaultAddress->last_name,
                    'address_1' => $defaultAddress->address_1,
                    'address_2' => $defaultAddress->address_2,
                    'city' => $defaultAddress->city,
                    'state' => $defaultAddress->state,
                    'postcode' => $defaultAddress->postal_code,
                    'country' => $defaultAddress->country,
                ];
            }

            // Get unlocked achievement keys
            $unlockedAchievementKeys = \App\Models\UserAchievement::where('user_id', $user->id)
                ->pluck('achievement_key')
                ->toArray();

            // Get custom fields from user meta
            $user_meta = $user->meta ?: [];
            $custom_fields_definitions = \App\Models\CustomField::all()->toArray();
            $custom_fields_values = [];

            foreach ($custom_fields_definitions as $field) {
                $key = $field['key'];
                if (isset($user_meta[$key])) {
                    $custom_fields_values[$key] = $user_meta[$key];
                }
            }

            $customFields = null;
            if (! empty($custom_fields_definitions)) {
                $customFields = [
                    'definitions' => $custom_fields_definitions,
                    'values' => $custom_fields_values,
                ];
            }

            return new self(
                firstName: $user->first_name,
                lastName: $user->last_name,
                phoneNumber: $user->phone_number,
                referralCode: $user->referral_code,
                shippingAddress: $shippingAddress,
                unlockedAchievementKeys: $unlockedAchievementKeys,
                customFields: $customFields,
            );
        } catch (\Throwable $e) {
            throw new \App\Exceptions\DataTransformationException(
                \App\Models\User::class,
                self::class,
                $e->getMessage()
            );
        }
    }
}
