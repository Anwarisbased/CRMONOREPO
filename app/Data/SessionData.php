<?php

namespace App\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class SessionData extends Data
{
    public function __construct(
        public int $id,
        #[MapName('first_name')]
        public ?string $firstName,
        #[MapName('last_name')]
        public ?string $lastName,
        public string $email,
        #[MapName('points_balance')]
        public int $pointsBalance = 0,
        public ?array $rank = null,
        #[MapName('shipping_address')]
        public ?array $shippingAddress = null,
        #[MapName('referral_code')]
        public ?string $referralCode = null,
        #[MapName('feature_flags')]
        public ?array $featureFlags = null,
        #[MapName('rank_progress')]
        public ?array $rankProgress = null,
    ) {}

    /**
     * Create from User model
     */
    public static function fromModel(\App\Models\User $user, ?\App\Models\UserAddress $address): self
    {
        try {
            // Eager load relationships if they aren't already loaded
            $user->loadMissing(['rank', 'defaultAddress']);

            $rankData = null;
            if ($user->rank) {
                $rankData = [
                    'key' => $user->rank->key,
                    'name' => $user->rank->name,
                    'points_required' => $user->rank->points_required,
                    'point_multiplier' => $user->rank->point_multiplier,
                ];
            }

            $shippingAddressData = null;
            if ($user->defaultAddress) {
                $shippingAddressData = [
                    'first_name' => $user->defaultAddress->first_name,
                    'last_name' => $user->defaultAddress->last_name,
                    'address_1' => $user->defaultAddress->address_1,
                    'address_2' => $user->defaultAddress->address_2,
                    'city' => $user->defaultAddress->city,
                    'state' => $user->defaultAddress->state,
                    'postal_code' => $user->defaultAddress->postal_code,
                    'country' => $user->defaultAddress->country,
                    'phone' => $user->defaultAddress->phone,
                ];
            }

            // Calculate rank progress
            // We need to instantiate RankService, or better, resolve it from container
            $rankService = app(\App\Services\RankService::class);
            $rankProgress = $rankService->getRankProgressForApi($user);

            return new self(
                id: $user->id,
                firstName: $user->first_name,
                lastName: $user->last_name,
                email: $user->email,
                pointsBalance: $user->points_balance ?? 0,
                rank: $rankData,
                shippingAddress: $shippingAddressData,
                referralCode: $user->referral_code,
                featureFlags: (array) ($user->feature_flags ?? []),
                rankProgress: $rankProgress,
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
