<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class HistoryItemData extends Data
{
    public function __construct(
        public int $id,
        #[MapName('date')]
        public string $date,
        #[MapName('action_type')]
        #[Validation(['required', 'string', 'max:50'])]
        public string $actionType,
        #[Validation(['required', 'string', 'max:255'])]
        public string $description,
        #[MapName('points_change')]
        #[Validation(['integer'])]
        public int $pointsChange,
    ) {
    }

    public static function fromModel(\App\Models\ActionLog $actionLog): self
    {
        try {
            $meta = is_string($actionLog->meta_data) ? json_decode($actionLog->meta_data, true) : $actionLog->meta_data;
            
            return new self(
                $actionLog->log_id,
                $actionLog->created_at->toISOString(),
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