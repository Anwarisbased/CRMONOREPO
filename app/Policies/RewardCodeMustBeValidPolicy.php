<?php

namespace App\Policies;

use App\Models\RewardCode as RewardCodeModel;
use Exception;

final class RewardCodeMustBeValidPolicy implements ValidationPolicyInterface
{
    public function __construct() {}

    /**
     * @param  string  $value
     *
     * @throws Exception When reward code is invalid or already used
     */
    public function check($value): void
    {
        if (! is_string($value)) {
            throw new \InvalidArgumentException('This policy requires a string reward code.');
        }

        $codeExists = RewardCodeModel::where('code', $value)
            ->where('is_used', 0)
            ->exists();
        if (! $codeExists) {
            throw new Exception("The reward code {$value} is invalid or has already been used.", 409); // 409 Conflict
        }
    }
}
