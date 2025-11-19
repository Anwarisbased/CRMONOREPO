<?php
namespace App\Policies;

use App\Domain\ValueObjects\Sku;
use Exception;

final class ProductMustExistForSkuPolicy implements ValidationPolicyInterface {
    public function __construct() {}

    /**
     * @param Sku $value
     * @throws Exception When SKU does not correspond to an actual product
     */
    public function check($value): void {
        if (!$value instanceof Sku) {
            throw new \InvalidArgumentException('This policy requires a Sku object.');
        }

        if (!\App\Models\Product::where('sku', $value->value)->exists()) {
            throw new Exception("The SKU {$value} does not correspond to an actual product.", 404); // 404 Not Found
        }
    }
}