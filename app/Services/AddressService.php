<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AddressService
{
    /**
     * Get all addresses for a user, ordered by default status and creation date
     */
    public function getUserAddresses(User $user): Collection
    {
        return $user->addresses()
            ->orderBy('is_default', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Create a new address for a user
     */
    public function createAddress(User $user, array $data): UserAddress
    {
        return DB::transaction(function () use ($user, $data) {
            // Check if this is the user's first address OR if is_default is true
            $isFirstAddress = $user->addresses()->count() === 0;

            if ($isFirstAddress || ($data['is_default'] ?? false)) {
                $this->unsetDefaults($user);

                // If it's the first address, force is_default to true
                if ($isFirstAddress) {
                    $data['is_default'] = true;
                }
            }

            return $user->addresses()->create($data);
        });
    }

    /**
     * Update an existing address
     */
    public function updateAddress(User $user, UserAddress $address, array $data): UserAddress
    {
        return DB::transaction(function () use ($user, $address, $data) {
            // If is_default is being set to true, unset all other defaults
            if ($data['is_default'] ?? false) {
                $this->unsetDefaults($user);
            }

            $address->update($data);

            return $address;
        });
    }

    /**
     * Delete an address
     */
    public function deleteAddress(User $user, UserAddress $address): void
    {
        $wasDefault = $address->is_default;

        $address->delete();

        // If the deleted address was the default, set the oldest remaining address as default
        if ($wasDefault) {
            $oldestAddress = $user->addresses()->orderBy('created_at', 'asc')->first();
            if ($oldestAddress) {
                $oldestAddress->update(['is_default' => true]);
            }
        }
    }

    /**
     * Unset all default addresses for a user
     * This method clears the is_default flag from all addresses for the given user.
     * It's used to maintain data integrity when managing default addresses.
     *
     * @param  User  $user  The user whose default addresses should be unset
     */
    public function unsetDefaults(User $user): void
    {
        $user->addresses()->update(['is_default' => false]);
    }

    /**
     * Update or create the user's default address
     *
     * @param  array  $data  Address data
     */
    public function updateOrCreateDefaultAddress(User $user, array $data): UserAddress
    {
        return DB::transaction(function () use ($user, $data) {
            $defaultAddress = $user->defaultAddress;

            if ($defaultAddress) {
                // Update existing default address
                $defaultAddress->update($data);

                return $defaultAddress;
            } else {
                // Create new address as default
                $data['is_default'] = true;

                return $user->addresses()->create($data);
            }
        });
    }
}
