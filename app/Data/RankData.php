<?php

namespace App\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class RankData extends Data
{
    public function __construct(
        public string $key,
        public string $name,
        public ?string $description = null,
        #[MapName('points_required')]
        public int $pointsRequired = 0,
        #[MapName('point_multiplier')]
        public float $pointMultiplier = 1.0,
        #[MapName('is_active')]
        public bool $isActive = true,
        #[MapName('sort_order')]
        public int $sortOrder = 0,
        public ?array $benefits = [],
        #[MapName('created_at')]
        public ?string $createdAt = null,
        #[MapName('updated_at')]
        public ?string $updatedAt = null,
    ) {}

    public static function fromModel(\App\Models\Rank $rank): self
    {
        try {
            return new self(
                key: $rank->key,
                name: $rank->name,
                description: $rank->description,
                pointsRequired: $rank->points_required,
                pointMultiplier: $rank->point_multiplier,
                isActive: $rank->is_active,
                sortOrder: $rank->sort_order ?? 0,
                benefits: $rank->benefits,
                createdAt: $rank->created_at,
                updatedAt: $rank->updated_at,
            );
        } catch (\Throwable $e) {
            throw new \App\Exceptions\DataTransformationException(
                \App\Models\Rank::class,
                self::class,
                $e->getMessage()
            );
        }
    }
}
