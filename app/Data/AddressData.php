<?php

namespace App\Data;

use App\Exceptions\DataTransformationException;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class AddressData extends Data
{
    public function __construct(
        #[Validation(['integer', 'min:0'])]
        public int $id,
        #[Validation(['nullable', 'string', 'max:255'])]
        public ?string $label,
        #[MapName('first_name')]
        #[Validation(['required', 'string', 'max:100'])]
        public string $firstName,
        #[MapName('last_name')]
        #[Validation(['required', 'string', 'max:100'])]
        public string $lastName,
        #[MapName('address_1')]
        #[Validation(['required', 'string', 'max:255'])]
        public string $address1,
        #[MapName('address_2')]
        #[Validation(['nullable', 'string', 'max:255'])]
        public ?string $address2,
        #[Validation(['required', 'string', 'max:100'])]
        public string $city,
        #[Validation(['required', 'string', 'max:100'])]
        public string $state,
        #[MapName('postal_code')]
        #[Validation(['required', 'string', 'max:20'])]
        public string $postalCode,
        #[Validation(['required', 'string', 'max:100'])]
        public string $country,
        #[Validation(['nullable', 'string', 'max:20'])]
        public ?string $phone,
        #[MapName('is_default')]
        #[Validation(['boolean'])]
        public bool $isDefault,
    ) {
    }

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