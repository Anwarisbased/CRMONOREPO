<?php

namespace App\Services;

use App\Models\User;
use App\Models\Campaign;
use App\Models\ActionLog;
use App\Data\Campaign\CampaignProgressData;
use App\Data\Campaign\CampaignStepData;

class CampaignService
{
    /**
     * Get the progress of the active scan campaign for the given user
     * 
     * @param User $user
     * @return CampaignProgressData|null
     */
    public function getActiveScanCampaignProgress(User $user): ?CampaignProgressData
    {
        // Query for Active Scan Campaign
        $campaign = Campaign::where('type', 'scan')
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', now());
            })
            ->with(['steps' => function ($q) {
                $q->orderBy('trigger_count_threshold', 'asc');
            }])
            ->first();

        if (!$campaign) {
            return null;
        }

        // Count User's Scans
        $query = ActionLog::where('user_id', $user->id)
            ->where('action_type', 'scan');

        if ($campaign->start_date) {
            $query->where('created_at', '>=', $campaign->start_date);
        }

        $userScanCount = $query->count();

        // Build Step Data Array
        $stepsData = [];
        $steps = $campaign->steps;

        foreach ($steps as $index => $step) {
            $threshold = $step->trigger_count_threshold;
            $isCompleted = $userScanCount >= $threshold;

            // Determine previous threshold
            $prevThreshold = 0;
            if ($index > 0) {
                $prevThreshold = $steps[$index - 1]->trigger_count_threshold;
            }

            $isCurrent = !$isCompleted && ($userScanCount >= $prevThreshold);

            // Set status
            $status = 'locked';
            if ($isCompleted) {
                $status = 'completed';
            } elseif ($isCurrent) {
                $status = 'current';
            }

            // Use fromModel method to create the DTO with centralized mapping and formatting
            // Pass the proper step number as $index + 1
            $stepsData[] = CampaignStepData::fromModel($step, $status, $index + 1);
        }

        // Return CampaignProgressData
        return CampaignProgressData::fromModel(
            $campaign,
            $userScanCount,
            $stepsData
        );
    }
}