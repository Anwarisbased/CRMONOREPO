<?php

namespace App\Listeners;

use App\Events\ProductScanned;
use App\Events\UserRankChanged;
use App\Events\ReferralConverted;
use App\Events\RewardRedeemed;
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
                    'product' => $event->product->toArray() ?? [],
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
                // Extract user from context
                $userSnapshot = $event->context['user_snapshot'] ?? null;
                if ($userSnapshot && is_array($userSnapshot)) {
                    // Extract user ID from user_snapshot.identity.user_id
                    $userId = $userSnapshot['identity']['user_id'] ?? null;
                    if ($userId) {
                        // Get the user model
                        $user = \App\Models\User::find($userId);
                        \Log::info('Extracted user from context for RewardRedeemed', [
                            'user_id' => $userId,
                            'user_found' => $user ? true : false,
                        ]);
                    }
                }
                // Create context from the new event structure
                $context = [
                    'user' => $event->user,
                    'order' => $event->order,
                ];
                \Log::info('Processing RewardRedeemed event', [
                    'user_id' => $user?->id ?? null,
                    'order_id' => $event->order->id,
                    'order_status' => $event->order->status?->value ?? $event->order->status,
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
                'context_present' => !empty($context),
            ]);
        }
    }
}