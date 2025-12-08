<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * CDP Service
 * Simplified: Uses int instead of UserId
 */
class CDPService
{
    private RankService $rankService;

    public function __construct(RankService $rankService)
    {
        $this->rankService = $rankService;
    }

    /**
     * The single entry point for tracking all events.
     */
    public function track(int $user_id, string $event_name, array $properties = [])
    {
        $user_snapshot = $this->build_user_snapshot($user_id);
        $final_payload = array_merge($properties, ['user_snapshot' => $user_snapshot]);

        // In a real implementation, this is where you would get your API keys.
        // For now, we will log the event to the debug log instead of making a real API call.
        // This allows us to develop and test the event structure without needing live credentials.
        Log::info('[CannaRewards CDP Event] User ID: '.$user_id.' | Event: '.$event_name.' | Payload: '.json_encode($final_payload));
    }

    /**
     * Builds the rich user snapshot object that is attached to every event.
     */
    private function build_user_snapshot(int $user_id): array
    {
        $user = \App\Models\User::find($user_id);
        if (! $user) {
            return [];
        }

        $rank_dto = $this->rankService->getUserRank($user_id);

        // Get points from user model
        $points_balance = (int) $user->points_balance;
        $lifetime_points = (int) $user->lifetime_points;

        return [
            'identity' => [
                'user_id' => $user_id,
                'email' => $user->email,
                'first_name' => $user->first_name ?? '',
                'created_at' => $user->created_at.'Z',
            ],
            'economy' => [
                'points_balance' => $points_balance,
                'lifetime_points' => $lifetime_points,
            ],
            'status' => [
                'rank_key' => (string) $rank_dto->key,
                'rank_name' => $rank_dto->name,
            ],
        ];
    }
}
