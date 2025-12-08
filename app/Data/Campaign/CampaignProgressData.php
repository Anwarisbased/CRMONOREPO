<?php

namespace App\Data\Campaign;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class CampaignProgressData extends Data
{
    /**
     * @param  CampaignStepData[]  $steps
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $description,
        #[MapName('user_current_count')]
        public int $userCurrentCount,
        #[MapName('total_steps')]
        public int $totalSteps,
        public array $steps,
    ) {}

    /**
     * Create CampaignProgressData from Campaign model and calculated steps
     *
     * @param  array  $campaignStepsData  Array of CampaignStepData instances
     */
    public static function fromModel(
        \App\Models\Campaign $campaign,
        int $userCurrentCount,
        array $campaignStepsData
    ): self {
        try {
            return new self(
                id: $campaign->id,
                name: $campaign->name,
                description: $campaign->description,
                userCurrentCount: $userCurrentCount,
                totalSteps: count($campaignStepsData),
                steps: $campaignStepsData,
            );
        } catch (\Throwable $e) {
            throw new \App\Exceptions\DataTransformationException(
                \App\Models\Campaign::class,
                self::class,
                $e->getMessage()
            );
        }
    }
}
