<?php

namespace App\Services;

use App\Models\ActionLog;

/**
 * Context Builder Service
 */
class ContextBuilderService
{
    private RankService $rankService;

    public function __construct(
        RankService $rankService
    ) {
        $this->rankService = $rankService;
    }

    /**
     * Builds the complete, enriched context for a given event.
     */
    public function build_event_context(\App\Domain\ValueObjects\UserId $user_id, ?object $product_post = null): array
    {
        return [
            'user_snapshot' => $this->build_user_snapshot($user_id),
            'product_snapshot' => $product_post ? $this->build_product_snapshot($product_post) : null,
            'event_context' => $this->build_event_context_snapshot(),
        ];
    }

    /**
     * Assembles the complete user_snapshot object according to the Data Taxonomy.
     */
    private function build_user_snapshot(\App\Domain\ValueObjects\UserId $user_id): array
    {
        $user = \App\Models\User::find($user_id->toInt());
        if (! $user) {
            return [];
        }

        // --- THIS IS THE FIX ---
        // Instead of a direct DB query, we use the clean, abstracted repository method.
        $total_scans = ActionLog::where('user_id', $user_id->toInt())
            ->where('action_type', 'scan')
            ->count();
        // --- END FIX ---

        $rank_dto = $this->rankService->getUserRank($user_id);

        // Get points from user model
        $points_balance = (int) $user->points_balance;
        $lifetime_points = (int) $user->lifetime_points;

        return [
            'identity' => [
                'user_id' => $user_id->toInt(),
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
            'engagement' => [
                'total_scans' => $total_scans,
            ],
        ];
    }

    /**
     * Assembles the complete product_snapshot object from a post object.
     */
    private function build_product_snapshot(object $product_post): array
    {
        // In a pure Laravel implementation, we would have a proper Product model
        // For now, return a basic structure
        return [
            'identity' => [
                'product_id' => $product_post->ID ?? 0,
                'sku' => $product_post->sku ?? '',
                'product_name' => $product_post->post_title ?? '',
            ],
            'economy' => [
                'points_award' => (int) ($product_post->points_award ?? 0),
                'points_cost' => (int) ($product_post->points_cost ?? 0),
            ],
            'taxonomy' => [
                'product_form' => 'Vape', // Placeholder
                'strain_type' => 'Sativa', // Placeholder
            ],
        ];
    }

    /**
     * Assembles the event_context snapshot from server variables.
     */
    private function build_event_context_snapshot(): array
    {
        return [
            'time' => [
                'timestamp_utc' => gmdate('Y-m-d\TH:i:s\Z'),
            ],
            'location' => [
                // FIXED: Use Laravel request helper to get correct client IP
                'ip_address' => request()->ip() ?? '127.0.0.1',
            ],
            'device' => [
                // FIXED: Use Laravel request helper for User Agent
                'user_agent' => request()->userAgent() ?? 'unknown',
            ],
        ];
    }
}
