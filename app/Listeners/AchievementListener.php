<?php

namespace App\Listeners;

use App\Services\AchievementService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class AchievementListener implements ShouldQueue
{
    use InteractsWithQueue;

    private AchievementService $achievementService;

    public function __construct(AchievementService $achievementService)
    {
        $this->achievementService = $achievementService;
    }

    public function handle($event): void
    {
        // This listener is "polymorphic". It inspects the type of $event it receives
        $eventName = get_class($event);
        \Log::info('AchievementListener.handle called', [
            'event_name' => $eventName,
        ]);

        $user = null;
        $context = [];

        // Extract the user and build the context based on the event type
        switch ($eventName) {
            case \App\Events\StandardProductScanned::class:
                $user = $event->user;
                $context = [
                    'product' => $event->product->toArray() ?? [],
                    'points_awarded' => $event->pointsAwarded ?? 0,
                ];
                \Log::info('Processing StandardProductScanned event', [
                    'user_id' => $user->id ?? null,
                    'context' => $context,
                ]);
                break;

            case \App\Events\FirstProductScanned::class:
                $user = $event->user;
                $context = [
                    'product' => $event->commercialGood->toArray() ?? [],
                    'points_awarded' => $event->pointsAwarded ?? 0,
                ];
                \Log::info('Processing FirstProductScanned event', [
                    'user_id' => $user->id ?? null,
                    'context' => $context,
                ]);
                break;

            case \App\Events\UserRankChanged::class:
                $user = $event->user;
                $context = [
                    'old_rank' => $event->oldRank?->toArray() ?? [],
                    'new_rank' => $event->newRank?->toArray() ?? [],
                ];
                \Log::info('Processing UserRankChanged event', [
                    'user_id' => $user->id ?? null,
                    'context' => $context,
                ]);
                break;

            case \App\Events\ReferralConverted::class:
                $user = $event->referrer; // For referral achievements, the referrer would unlock achievements
                $context = [
                    'referrer' => $event->referrer->toArray(),
                    'invitee' => $event->invitee->toArray(),
                ];
                \Log::info('Processing ReferralConverted event', [
                    'user_id' => $user->id ?? null,
                    'context' => $context,
                ]);
                break;

            case \App\Events\RewardRedeemed::class:
                $user = $event->user; // Directly access the public property

                // Build context manually since it's not passed in the event
                $context = [
                    'user' => $user,
                    'order' => $event->order,
                    'points_cost' => $event->order->points_cost ?? 0, // Safely access points_cost
                ];

                \Log::info('Processing RewardRedeemed event', [
                    'user_id' => $user->id,
                    'order_id' => $event->order->id,
                ]);
                break;

                // Add more cases as needed for other events that can trigger achievements
            default:
                \Log::info('Unknown event type received by AchievementListener', [
                    'event_name' => $eventName,
                ]);
                break;
        }

        // If we have a user, evaluate achievements
        if ($user && $context) {
            \Log::info('Evaluating achievements for user', [
                'user_id' => $user->id ?? null,
                'event_name' => $eventName,
                'context_keys' => array_keys($context),
            ]);
            $this->achievementService->evaluateEvent($user, $eventName, $context);
        } else {
            \Log::info('Skipping achievement evaluation - no user or context', [
                'event_name' => $eventName,
                'user_present' => $user ? true : false,
                'context_present' => ! empty($context),
            ]);
        }
    }
}
