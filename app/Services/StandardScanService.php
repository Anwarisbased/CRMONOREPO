<?php
namespace App\Services;

final class StandardScanService {
    public function __construct(
        private EconomyService $economyService
    ) {}

    public function grantPointsForStandardScan(array $payload): void {
        $user_id = $payload['user_snapshot']['identity']['user_id'] ?? 0;
        $product_id = $payload['product_snapshot']['identity']['product_id'] ?? 0;
        $product_name = $payload['product_snapshot']['identity']['product_name'] ?? 'product';

        if ($user_id > 0 && $product_id > 0) {
            $user = \App\Models\User::find($user_id);
            if ($user) {
                $product = \App\Models\Product::find($product_id);
                $base_points = $product ? $product->points_award : 0;
                if ($base_points > 0) {
                    $this->economyService->grantPoints($user, $base_points, 'Product Scan: ' . $product_name);
                }
            }
        }
    }
}