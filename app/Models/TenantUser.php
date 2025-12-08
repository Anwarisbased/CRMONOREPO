<?php

namespace App\Models;

use App\Models\RewardCode;
use App\Models\Traits\HasPoints;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

class TenantUser extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasPoints;

    /**
     * This model lives in the TENANT database.
     */
    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'email',
        'password',
        'phone_number',

        // Loyalty Economy Columns
        'points_balance',
        'lifetime_points',
        'current_rank_key',
        'referral_code',
        'referred_by_user_id',

        // State Flags (Denormalized)
        'has_received_welcome_gift',

        // Meta bag for random stuff
        'meta',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'points_balance' => 'integer',
        'lifetime_points' => 'integer',
        'has_received_welcome_gift' => 'boolean',
        'meta' => 'array',
    ];

    /**
     * Process a QR Scan.
     */
    public function scan(RewardCode $code): array
    {
        return DB::transaction(function () use ($code) {

            // Check if code is already used before processing
            if ($code->is_used) {
                throw new \Exception('This code has already been used.');
            }

            // 1. Mark Code Used
            $code->update([
                'is_used' => true,
                'user_id' => $this->id, // Track who claimed it
                'claimed_at' => now(),
            ]);

            // 2. Determine Logic Path
            // CHECK THE FLAG, NOT THE LOGS!
            if (! $this->has_received_welcome_gift) {
                return $this->processFirstScan($code);
            }

            return $this->processStandardScan($code);
        });
    }

    private function processFirstScan(RewardCode $code): array
    {
        // Update State
        $this->update(['has_received_welcome_gift' => true]);

        // Grant 0 points (or a specific amount), but Trigger "Welcome Gift" Logic
        // In a real app, this might create a $0 Order automatically.
        // For now, let's just log it and maybe fire an event.

        // We assume First Scan = No Points, Just Gift.
        // Or maybe 100 points bonus. Let's do a bonus.
        $bonus = 100;
        $this->grantPoints($bonus, 'Welcome Bonus');

        // Fire Event for Referrals (Sprint 4)
        // event(new FirstScanCompleted($this));

        return [
            'message' => 'Welcome! You unlocked your First Scan Bonus.',
            'points_earned' => $bonus
        ];
    }

    private function processStandardScan(RewardCode $code): array
    {
        // Get points from the Product associated with the code
        // Assuming RewardCode belongsTo CommercialGood (or Product)
        $product = $code->commercialGood;
        $points = $product ? $product->points_awarded : 0;

        $this->grantPoints($points, "Scanned: " . ($product->name ?? 'Unknown Item'));

        return [
            'message' => 'Successfully scanned product.',
            'points_earned' => $points
        ];
    }
}