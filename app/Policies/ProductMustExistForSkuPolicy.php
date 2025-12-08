<?php

namespace App\Policies;

use Exception;

final class ProductMustExistForSkuPolicy implements ValidationPolicyInterface
{
    public function __construct() {}

    /**
     * @param  string  $value
     *
     * @throws Exception When SKU does not correspond to an actual product
     */
    public function check($value): void
    {
        if (! is_string($value)) {
            throw new \InvalidArgumentException('This policy requires a string SKU.');
        }

        if (! \App\Models\RewardItem::where('sku', $value)->exists()) {
            throw new Exception("The SKU {$value} does not correspond to an actual product.", 404); // 404 Not Found
        }
    }
}
