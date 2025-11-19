<?php
namespace App\Policies;

use Exception;
use Illuminate\Support\Facades\Config;

class RegistrationMustBeEnabledPolicy implements ValidationPolicyInterface {
    
    /**
     * This policy doesn't depend on a value, so the parameter is ignored.
     * It checks a global system state.
     */
    public function check($value): void {
        if (!config('auth.register_enabled', true)) {
            throw new Exception('User registration is currently disabled.', 403);
        }
    }
}