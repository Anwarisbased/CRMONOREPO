<?php
namespace App\Commands;

/**
 * Deprecated placeholder for the previous command handler.
 *
 * The actual registration-with-token logic has been moved into
 * App\Services\UserService::registerWithToken(). This file remains as a
 * temporary shim to avoid breaking references while the refactor completes.
 */
final class RegisterWithTokenCommandHandler
{
    public function __construct()
    {
        throw new \BadMethodCallException('RegisterWithTokenCommandHandler has been removed. Use App\\Services\\UserService::registerWithToken() instead.');
    }
}