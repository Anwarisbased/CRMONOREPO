<?php

namespace App\Policies;

use App\Models\RewardCode as RewardCodeModel;
use Exception;
use Illuminate\Support\Facades\Log;

final class UnauthenticatedCodeIsValidPolicy implements ValidationPolicyInterface {
    
    public function __construct() {
    }
    
    public function check($value): void {
        
        $codeExists = RewardCodeModel::where('code', $value)
            ->where('is_used', 0)
            ->exists();
            
        if (!$codeExists) {
            // Add the 409 status code to the exception
            Log::error("Throwing exception with code 409 for invalid code: " . $value);
            throw new Exception("The reward code {$value} is invalid or has already been used.", 409);
        }
    }
}