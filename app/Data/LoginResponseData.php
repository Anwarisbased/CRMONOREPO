<?php

namespace App\Data;

use Spatie\LaravelData\Data;

class LoginResponseData extends Data
{
    public function __construct(
        public string $token,
        public array $user,
    ) {
    }
    
    public static function fromServiceResponse(string $token, array $user): self
    {
        try {
            return new self(
                token: $token,
                user: $user
            );
        } catch (\Throwable $e) {
            throw new \App\Exceptions\DataTransformationException(
                'Service Response',
                self::class,
                $e->getMessage()
            );
        }
    }
}