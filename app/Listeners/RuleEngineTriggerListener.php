<?php

namespace App\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use App\Services\RulesEngineService;

class RuleEngineTriggerListener
{
    /**
     * Create the event listener.
     */
    public function __construct(private RulesEngineService $rulesEngine)
    {
        //
    }

    /**
     * Handle events dynamically
     */
    public function handle($event): void
    {
        // Get the event class name
        $eventName = get_class($event);
        
        // Extract event properties into context array
        $context = $this->extractContextFromEvent($event);
        
        // Process the event through the rules engine
        $this->rulesEngine->processEvent($eventName, $context);
    }
    
    /**
     * Subscribe to all major business events
     */
    public function subscribe($events)
    {
        // Subscribe to all events that might trigger rules
        $events->listen([
            'App\Events\ProductScanned',
            'App\Events\StandardProductScanned',
            'App\Events\FirstProductScanned',
            'App\Events\OrderCreated',
            'App\Events\OrderStatusChanged',
            'App\Events\UserRankChanged',
            'App\Events\PointsToBeGranted',
            'App\Events\UserPointsGranted',
            'App\Events\ReferralConverted',
            'App\Events\RewardRedeemed',
            'App\Events\AchievementUnlocked',
            'App\Events\AchievementCriteriaMet',
        ], static::class);
    }

    /**
     * Extract context data from an event object
     */
    private function extractContextFromEvent($event): array
    {
        $context = [];
        
        // Get all public properties of the event
        $eventProperties = get_object_vars($event);
        
        foreach ($eventProperties as $key => $value) {
            if ($value instanceof \App\Models\User) {
                // If it's a User model, include relevant user data
                $context['user'] = $value;
                $context['user_snapshot'] = [
                    'id' => $value->id,
                    'name' => $value->name,
                    'email' => $value->email,
                    'points_balance' => $value->points_balance,
                    'current_rank_key' => $value->current_rank_key,
                    'referral_code' => $value->referral_code,
                ];
            } elseif ($value instanceof \App\Models\Order) {
                // If it's an Order model, include relevant order data
                $context['order'] = $value;
                $context['order_snapshot'] = [
                    'id' => $value->id,
                    'order_number' => $value->order_number,
                    'status' => $value->status,
                    'points_cost' => $value->points_cost,
                    'user_id' => $value->user_id,
                ];
            } elseif ($value instanceof \App\Models\Product) {
                // If it's a Product model, include relevant product data
                $context['product'] = $value;
                $context['product_snapshot'] = [
                    'id' => $value->id,
                    'name' => $value->name,
                    'sku' => $value->sku,
                    'points_cost' => $value->points_cost,
                ];
            } elseif ($value instanceof \App\Models\Achievement) {
                // If it's an Achievement model, include relevant achievement data
                $context['achievement'] = $value;
                $context['achievement_snapshot'] = [
                    'achievement_key' => $value->achievement_key,
                    'title' => $value->title,
                    'description' => $value->description,
                    'points_reward' => $value->points_reward,
                    'trigger_count' => $value->trigger_count,
                ];
            } else {
                // For other values, add them directly to context
                $context[$key] = $value;
            }
        }
        
        return $context;
    }
}