<?php

namespace App\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class HistoryItemData extends Data
{
    public function __construct(
        public int $id,
        #[MapName('date')]
        public string $date,
        #[MapName('action_type')]
        public string $actionType,
        public string $description,
        #[MapName('points_change')]
        public int $pointsChange,
    ) {}

    public static function fromModel(\App\Models\ActionLog $actionLog): self
    {
        try {
            $meta = $actionLog->meta_data ?? [];

            return new self(
                $actionLog->log_id,
                $actionLog->created_at->toIso8601String(),
                $actionLog->action_type,
                $meta['description'] ?? ucfirst(str_replace('_', ' ', $actionLog->action_type)),
                $meta['points_change'] ?? 0
            );
        } catch (\Throwable $e) {
            throw new \App\Exceptions\DataTransformationException(
                \App\Models\ActionLog::class,
                self::class,
                $e->getMessage()
            );
        }
    }
}
