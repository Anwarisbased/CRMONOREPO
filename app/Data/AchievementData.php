<?php

namespace App\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class AchievementData extends Data
{
    public function __construct(
        #[MapName('achievement_key')]
        public string $key,
        public string $title,
        public ?string $description = null,
        #[MapName('points_reward')]
        public int $pointsReward = 0,
        public ?string $rarity = null,
        #[MapName('icon_url')]
        public ?string $iconUrl = null,
        #[MapName('is_active')]
        public bool $isActive = true,
        #[MapName('trigger_event')]
        public ?string $triggerEvent = null,
        #[MapName('trigger_count')]
        public int $triggerCount = 1,
        public ?array $conditions = [],
        public ?string $category = null,
        #[MapName('sort_order')]
        public int $sortOrder = 0,
        public ?string $type = null,
        #[MapName('created_at')]
        public ?string $createdAt = null,
        #[MapName('updated_at')]
        public ?string $updatedAt = null,
    ) {}

    public static function fromModel(\App\Models\Achievement $achievement): self
    {
        try {
            return new self(
                key: $achievement->achievement_key,
                title: $achievement->title,
                description: $achievement->description,
                pointsReward: $achievement->points_reward,
                rarity: $achievement->rarity,
                iconUrl: $achievement->icon_url,
                isActive: $achievement->is_active,
                triggerEvent: $achievement->trigger_event,
                triggerCount: $achievement->trigger_count,
                conditions: $achievement->conditions,
                category: $achievement->category,
                sortOrder: $achievement->sort_order,
                type: $achievement->type,
                createdAt: $achievement->created_at,
                updatedAt: $achievement->updated_at,
            );
        } catch (\Throwable $e) {
            throw new \App\Exceptions\DataTransformationException(
                \App\Models\Achievement::class,
                self::class,
                $e->getMessage()
            );
        }
    }
}
