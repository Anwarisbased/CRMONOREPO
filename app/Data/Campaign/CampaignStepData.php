<?php

namespace App\Data\Campaign;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class CampaignStepData extends Data
{
    public function __construct(
        #[MapName('step_number')]
        #[Validation(['integer', 'min:0'])]
        public int $stepNumber,
        #[Validation(['required', 'string', 'max:255'])]
        public string $label,
        #[Validation(['required', 'string', 'max:1000'])]
        public string $description,
        #[MapName('reward_text')]
        #[Validation(['required', 'string', 'max:255'])]
        public string $rewardText,
        #[Validation(['required', 'string', 'in:locked,current,completed'])]
        public string $status, // values: 'locked', 'current', 'completed'
        #[Validation(['integer', 'min:0'])]
        public int $threshold,
    ) {
    }

    /**
     * Create CampaignStepData from CampaignStep model and calculated status
     *
     * @param \App\Models\CampaignStep $campaignStep
     * @param string $status Status value: 'locked', 'current', 'completed'
     * @param int $stepNumber The sequential number of the step (1-indexed)
     * @return self
     */
    public static function fromModel(\App\Models\CampaignStep $campaignStep, string $status, int $stepNumber = 1): self
    {
        try {
            // Format reward text based on the points_reward value
            $rewardText = $campaignStep->points_reward > 0 ? "+{$campaignStep->points_reward} pts" : "Badge";

            return new self(
                stepNumber: $stepNumber,
                label: $campaignStep->title,
                description: $campaignStep->description ?? '',
                rewardText: $rewardText,
                status: $status,
                threshold: $campaignStep->trigger_count_threshold,
            );
        } catch (\Throwable $e) {
            throw new \App\Exceptions\DataTransformationException(
                \App\Models\CampaignStep::class,
                self::class,
                $e->getMessage()
            );
        }
    }
}