<?php

namespace App\Repositories;

use App\Models\RegistrationToken;

final class RegistrationTokenRepository
{
    public function findByToken(string $token): ?RegistrationToken
    {
        return RegistrationToken::where('token', $token)->first();
    }

    /**
     * Find a token using a SELECT ... FOR UPDATE lock. Caller must be inside a DB transaction.
     * Returns null if not found.
     */
    public function findByTokenForUpdate(string $token): ?RegistrationToken
    {
        return RegistrationToken::where('token', $token)->lockForUpdate()->first();
    }

    public function create(array $data): RegistrationToken
    {
        return RegistrationToken::create($data);
    }

    public function markUsed(RegistrationToken $token): void
    {
        $token->markUsed();
    }
}
