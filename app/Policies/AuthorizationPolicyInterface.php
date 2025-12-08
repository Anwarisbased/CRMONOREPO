<?php

namespace App\Policies;

/**
 * Defines a contract for a policy that checks if a user is authorized to perform an action.
 * It should throw a domain-specific exception on failure.
 */
interface AuthorizationPolicyInterface
{
    public function check(int $userId, object $command): void;
}
