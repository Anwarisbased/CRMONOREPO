<?php

namespace App\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class ScanResultData extends Data
{
    public function __construct(
        #[Validation(['boolean'])]
        public bool $success,
        #[MapName('is_authentic')]
        #[Validation(['boolean'])]
        public bool $isAuthentic,
        #[MapName('product_name')]
        #[Validation(['required', 'string', 'max:255'])]
        public string $productName,
        #[MapName('batch_id')]
        #[Validation(['nullable', 'string', 'max:255'])]
        public ?string $batchId,
        #[MapName('points_earned')]
        #[Validation(['integer', 'min:0'])]
        public int $pointsEarned,
        #[MapName('new_balance')]
        #[Validation(['integer', 'min:0'])]
        public int $newBalance,
        #[Validation(['nullable', 'string', 'max:500'])]
        public ?string $message = null,
    ) {
    }

    /**
     * Create ScanResultData from RewardCode model and additional context
     *
     * @param \App\Models\RewardCode $rewardCode
     * @param int $pointsEarned
     * @param int $newBalance
     * @param bool $isAuthentic
     * @param string|null $message
     * @return self
     */
    public static function fromModel(
        \App\Models\RewardCode $rewardCode,
        int $pointsEarned,
        int $newBalance,
        bool $isAuthentic,
        ?string $message = null
    ): self {
        try {
            return new self(
                success: true,
                isAuthentic: $isAuthentic,
                productName: $rewardCode->product->name ?? 'Product Not Found',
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