<?php

namespace App\Data\Campaign;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class CampaignProgressData extends Data
{
    /**
     * @param CampaignStepData[] $steps
     */
    public function __construct(
        #[Validation(['integer', 'min:0'])]
        public int $id,
        #[Validation(['required', 'string', 'max:255'])]
        public string $name,
        #[Validation(['required', 'string', 'max:1000'])]
        public string $description,
        #[MapName('user_current_count')]
        #[Validation(['integer', 'min:0'])]
        public int $userCurrentCount,
        #[MapName('total_steps')]
        #[Validation(['integer', 'min:0'])]
        public int $totalSteps,
        #[Validation(['array'])]
        public array $steps,
    ) {
    }

    /**
     * Create CampaignProgressData from Campaign model and calculated steps
     *
     * @param \App\Models\Campaign $campaign
     * @param int $userCurrentCount
     * @param array $campaignStepsData Array of CampaignStepData instances
     * @return self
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