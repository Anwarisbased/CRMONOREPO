<?php
namespace App\Commands;

/**
 * Deprecated placeholder.
 *
 * The RegisterWithTokenCommand class was removed as part of a refactor.
 * Keep this placeholder temporarily to avoid autoload errors. Replace or delete
 * the file when you are ready to remove CQRS artifacts fully from the codebase.
 */
final class RegisterWithTokenCommand
{
    public function __construct()
    {
        throw new \BadMethodCallException('RegisterWithTokenCommand has been removed. Use App\\Services\\UserService::registerWithToken() instead.');
    }
}