<?php

namespace App\Policies;

use App\Models\User;
use Exception;

class EmailAddressMustBeUniquePolicy implements ValidationPolicyInterface
{
    /**
     * @param  string  $value
     */
    public function check($value): void
    {
        if (! is_string($value)) {
            throw new \InvalidArgumentException('This policy requires a string email address.');
        }

        $user = User::where('email', $value)->first();
        if ($user) {
            throw new Exception('An account with that email already exists.');
        }
    }
}
