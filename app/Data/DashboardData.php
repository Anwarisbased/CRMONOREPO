<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class DashboardData extends Data
{
    public function __construct(
        public array $user,
        #[MapName('rank_progress')]
        public array $rankProgress,
        #[MapName('engagement_metrics')]
        public array $engagementMetrics,
        #[MapName('recent_activity')]
        public array $recentActivity,
    ) {
    }
    
    public static function fromServiceResponse(array $dashboardData): self
    {
        try {
            return new self(
                $dashboardData['user'],
                $dashboardData['rank_progress'],
                $dashboardData['engagement_metrics'],
                $dashboardData['recent_activity']
            );
        } catch (\Throwable $e) {
            throw new \App\Exceptions\DataTransformationException(
                'Service Response',
                self::class,
                $e->getMessage()
            );
        }
    }
}