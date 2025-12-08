<?php

namespace App\Models\Traits;

use App\Models\ActionLog;
use Illuminate\Support\Facades\DB;

trait HasPoints
{
    /**
     * Grant points to the user.
     */
    public function grantPoints(int $amount, string $reason, array $meta = []): void
    {
        if ($amount <= 0) return;

        DB::transaction(function () use ($amount, $reason, $meta) {
            $this->increment('points_balance', $amount);
            $this->increment('lifetime_points', $amount);

            // Simple Action Log (No Service needed)
            ActionLog::create([
                'user_id' => $this->id,
                'action_type' => 'grant_points',
                'result' => true,
                'meta_data' => array_merge($meta, [
                    'amount' => $amount,
                    'reason' => $reason,
                    'new_balance' => $this->refresh()->points_balance
                ]),
                'created_at' => now(),
            ]);
            
            // Fire event for Rank Recalculation here later
            // event(new PointsChanged($this)); 
        });
    }

    /**
     * Deduct points (Spending).
     */
    public function deductPoints(int $amount, string $reason, array $meta = []): void
    {
        if ($this->points_balance < $amount) {
            throw new \Exception("Insufficient points. Balance: {$this->points_balance}, Required: {$amount}");
        }

        DB::transaction(function () use ($amount, $reason, $meta) {
            $this->decrement('points_balance', $amount);

            ActionLog::create([
                'user_id' => $this->id,
                'action_type' => 'deduct_points',
                'result' => true,
                'meta_data' => array_merge($meta, [
                    'amount' => -$amount,
                    'reason' => $reason,
                    'new_balance' => $this->refresh()->points_balance
                ]),
                'created_at' => now(),
            ]);
        });
    }
}