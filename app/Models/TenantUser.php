<?php

namespace App\Models;

use App\Models\Traits\HasPoints;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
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
}