<?php

namespace App\Commands;

/**
 * Deprecated placeholder for LoginUserCommand.
 *
 * Use App\Services\UserService::login() directly.
 */
final class LoginUserCommand
{
    public function __construct()
    {
        throw new \BadMethodCallException('LoginUserCommand has been removed. Use App\\Services\\UserService::login() instead.');
    }
}