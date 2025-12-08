<?php

namespace App\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class ScanResultData extends Data
{
    public function __construct(
        public bool $success,

        #[MapName('is_authentic')]
        public bool $isAuthentic,

        #[MapName('is_already_claimed')]
        public bool $isAlreadyClaimed,

        #[MapName('product_name')]
        public string $productName,

        #[MapName('batch_id')]
        public ?string $batchId,

        #[MapName('points_earned')]
        public int $pointsEarned,

        #[MapName('new_balance')]
        public int $newBalance,

        public ?string $message = null,
    ) {}

    /**
     * Create ScanResultData from various sources.
     */
    public static function make(
        \App\Models\RewardCode $rewardCode,
        int $pointsEarned,
        int $newBalance,
        bool $isAuthentic,
        bool $isAlreadyClaimed = false,
        ?string $message = null
    ): self {
        try {
            // The "success" flag determines if the claim action completed successfully (points granted).
            // If it's already claimed, success is false (we didn't claim it again),
            // but isAuthentic remains true (so the user sees the Green Checkmark).
            $success = $isAuthentic && ! $isAlreadyClaimed;

            return new self(
                success: $success,
                isAuthentic: $isAuthentic,
                isAlreadyClaimed: $isAlreadyClaimed,
                productName: $rewardCode->commercialGood->name ?? $rewardCode->product->name ?? 'Product Not Found',
                batchId: $rewardCode->batch_id,
                pointsEarned: $pointsEarned,
                newBalance: $newBalance,
                message: $message,
            );
        } catch (\Throwable $e) {
            throw new \App\Exceptions\DataTransformationException(
                \App\Models\RewardCode::class,
                self::class,
                $e->getMessage()
            );
        }
    }
}
