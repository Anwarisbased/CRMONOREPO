<?php

namespace App\Data;

use App\Exceptions\DataTransformationException;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class AddressData extends Data
{
    public function __construct(
        public int $id,
        public ?string $label,
        #[MapName('first_name')]
        public string $firstName,
        #[MapName('last_name')]
        public string $lastName,
        #[MapName('address_1')]
        public string $address1,
        #[MapName('address_2')]
        public ?string $address2,
        public string $city,
        public string $state,
        #[MapName('postal_code')]
        public string $postalCode,
        public string $country,
        public ?string $phone,
        #[MapName('is_default')]
        public bool $isDefault,
    ) {}

    public static function fromModel(\App\Models\UserAddress $address): self
    {
        try {
            return new self(
                id: $address->id,
                label: $address->label,
                firstName: $address->first_name,
                lastName: $address->last_name,
                address1: $address->address_1,
                address2: $address->address_2,
                city: $address->city,
                state: $address->state,
                postalCode: $address->postal_code,
                country: $address->country,
                phone: $address->phone,
                isDefault: $address->is_default,
            );
        } catch (\Throwable $e) {
            throw new DataTransformationException(
                \App\Models\UserAddress::class,
                self::class,
                $e->getMessage()
            );
        }
    }
}
