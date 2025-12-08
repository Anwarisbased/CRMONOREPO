<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\App;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $name
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property \Carbon\Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $phone_number
 * @property \Carbon\Carbon|null $date_of_birth
 * @property int $points_balance
 * @property int $lifetime_points
 * @property string $current_rank_key
 * @property string $referral_code
 * @property int|null $referred_by_user_id
 * @property bool $is_admin
 * @property string|null $remember_token
 * @property array|null $meta
 * @property \Carbon\Carbon|null $deleted_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property-read Rank|null $rank
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Achievement> $unlockedAchievements
 * @property-read \App\Models\UserAddress|null $defaultAddress
 */
class User extends Authenticatable implements FilamentUser
{
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_admin && $this->deleted_at === null;
    }
    
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'email',
        'email_verified_at',
        'password',
        'phone_number',
        'date_of_birth',
        'points_balance',
        'lifetime_points',
        'current_rank_key',
        'referral_code',
        'referred_by_user_id',
        'is_admin',
        'remember_token',
        'meta',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'date_of_birth' => 'date',
            'points_balance' => 'integer',
            'lifetime_points' => 'integer',
            'is_admin' => 'boolean',
            'referred_by_user_id' => 'integer',
            'meta' => 'array',
        ];
    }
    
    public function rank()
    {
        return $this->belongsTo(Rank::class, 'current_rank_key', 'key');
    }
    
    public function referredBy()
    {
        return $this->belongsTo(User::class, 'referred_by_user_id');
    }
    
    public function referrals()
    {
        return $this->hasMany(Referral::class, 'referrer_user_id');
    }
    
    /**
     * Boot the model and attach event listeners
     */
    protected static function boot(): void
    {
        parent::boot();
        
        // Dispatch UserCreated event when user is created
        /*
        static::created(function ($user) {
            event(new \App\Events\UserCreated($user, null));
        });
        */
    }
    
    /**
     * User's achievements relationship with progress
     */
    public function achievements()
    {
        return $this->belongsToMany(Achievement::class, 'user_achievements', 'user_id', 'achievement_key')
                    ->withPivot('trigger_count', 'unlocked_at')
                    ->withTimestamps();
    }
    
    /**
     * User's unlocked achievements relationship
     */
    public function unlockedAchievements()
    {
        return $this->belongsToMany(
            Achievement::class, 
            'user_achievements', 
            'user_id', 
            'achievement_key'
        )->whereNotNull('unlocked_at')
        ->withPivot('unlocked_at', 'trigger_count')->withTimestamps();
    }
    
    /**
     * User's orders relationship
     */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }
    
    
    /**
     * User's claimed reward codes relationship
     */
    public function claimedRewardCodes()
    {
        return $this->hasMany(RewardCode::class);
    }
    
    /**
     * User's action logs relationship
     */
    public function actionLogs()
    {
        return $this->hasMany(ActionLog::class, 'user_id', 'id');
    }
    
    /**
     * Get the user's notification preferences
     */
    public function notificationPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class);
    }

    /**
     * Get the user's saved addresses.
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(UserAddress::class);
    }

    /**
     * Get the user's default address.
     */
    public function defaultAddress(): HasOne
    {
        return $this->hasOne(UserAddress::class)->where('is_default', true);
    }

    /**
     * Get the user's active cart.
     * Returns the most recent cart for this user. Assumes that only one active cart
     * should exist per user at any given time, with older carts considered inactive.
     */
    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class)->latest();
    }

    /**
     * Helper method to check if user prefers a specific notification type via a specific channel
     */
    public function prefersNotification(string $type, string $channel): bool
    {
        // Force disable if global marketing consent is revoked AND it's a marketing notification
        if ($type === 'referrals' && !($this->meta['marketing_consent'] ?? false)) {
            return false;
        }

        $preference = $this->notificationPreferences->firstWhere('type', $type);
        // Default to true if no specific preference is set by the user (safe for transactional)
        if (!$preference) {
            return true;
        }
        return $preference->{"{$channel}_enabled"} ?? false;
    }
}
