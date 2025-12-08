<?php

namespace App\Data\Campaign;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class CampaignStepData extends Data
{
    public function __construct(
        #[MapName('step_number')]
        public int $stepNumber,
        public string $label,
        public string $description,
        #[MapName('reward_text')]
        public string $rewardText,
        public string $status, // values: 'locked', 'current', 'completed'
        public int $threshold,
    ) {}

    /**
     * Create CampaignStepData from CampaignStep model and calculated status
     *
     * @param  string  $status  Status value: 'locked', 'current', 'completed'
     * @param  int  $stepNumber  The sequential number of the step (1-indexed)
     */
    public static function fromModel(\App\Models\CampaignStep $campaignStep, string $status, int $stepNumber = 1): self
    {
        try {
            // Format reward text based on the points_reward value
            $rewardText = $campaignStep->points_reward > 0 ? "+{$campaignStep->points_reward} pts" : 'Badge';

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
