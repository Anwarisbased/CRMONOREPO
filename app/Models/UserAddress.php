<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * User Address Model
 * Represents a shipping/billing address associated with a user
 */
class UserAddress extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'label',
        'first_name',
        'last_name',
        'address_1',
        'address_2',
        'city',
        'state',
        'postal_code',
        'country',
        'phone',
        'is_default',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_default' => 'boolean',
    ];

    /**
     * Get the user that owns the address.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get a formatted string representation of the address.
     */
    public function toString(): string
    {
        $parts = collect([
            trim($this->first_name . ' ' . $this->last_name),
            $this->address_1,
            $this->city,
            $this->state . ' ' . $this->postal_code,
        ])->filter(fn($part) => !empty($part));

        return $parts->join(', ');
    }
}