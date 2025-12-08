<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property string $order_number
 * @property OrderStatus $status
 * @property int $points_cost
 * @property string|null $shipping_first_name
 * @property string|null $shipping_last_name
 * @property string|null $shipping_address_1
 * @property string|null $shipping_address_2
 * @property string|null $shipping_city
 * @property string|null $shipping_state
 * @property string|null $shipping_postcode
 * @property string|null $shipping_country
 * @property string|null $shipping_phone
 * @property string|null $tracking_number
 * @property \Carbon\Carbon|null $shipped_at
 * @property \Carbon\Carbon|null $delivered_at
 * @property bool $is_canna_redemption
 * @property string|null $notes
 * @property array|null $meta_data
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\OrderItem> $items
 * @property-read \App\Models\User $user
 */
class Order extends Model
{
    use HasFactory;

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($order) {
            if (empty($order->order_number)) {
                // Generate a unique order number
                $order->order_number = 'CR-' . strtoupper(uniqid());
            }
            
            // Set a default status if none is provided
            if (empty($order->status)) {
                $order->status = OrderStatus::PENDING->value;
            }
        });
        
        static::saving(function ($order) {
            // Ensure status is always a valid enum value
            if (empty($order->status)) {
                $order->status = OrderStatus::PENDING->value;
            }
        });
    }
    
    protected $fillable = [
        'user_id',
        'order_number',
        'status',
        'points_cost',
        'shipping_first_name',
        'shipping_last_name',
        'shipping_address_1',
        'shipping_address_2',
        'shipping_city',
        'shipping_state',
        'shipping_postcode',
        'shipping_country',
        'shipping_phone',
        'tracking_number',
        'shipped_at',
        'delivered_at',
        'is_canna_redemption',
        'notes',
        'meta_data',
    ];
    
    protected $casts = [
        'points_cost' => 'integer',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
        'is_canna_redemption' => 'boolean',
        'meta_data' => 'array',
        'status' => OrderStatus::class,
    ];
    
    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
    
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
    
    // Accessors
    public function getOrderNumberAttribute($value)
    {
        // Fix str_pad parameter type (needs string)
        return $value ?? 'CR-' . str_pad((string)$this->id, 6, '0', STR_PAD_LEFT);
    }
    
    // Scopes
    public function scopeRedemptions($query)
    {
        return $query->where('is_canna_redemption', true);
    }
    
    public function scopeByUser($query, User $user)
    {
        return $query->where('user_id', $user->id);
    }
    
    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }
    
    // Methods
    public function getTotalItemsAttribute(): int
    {
        return $this->items->sum('quantity');
    }
    
    public function getFormattedShippingAddressAttribute(): string
    {
        $parts = [
            $this->shipping_first_name . ' ' . $this->shipping_last_name,
            $this->shipping_address_1,
            $this->shipping_address_2,
            $this->shipping_city . ', ' . $this->shipping_state . ' ' . $this->shipping_postcode,
            $this->shipping_country,
        ];
        
        return implode("\n", array_filter($parts));
    }
    
    public function canBeCancelled(): bool
    {
        return in_array($this->status, [OrderStatus::PENDING, OrderStatus::PROCESSING]);
    }
    
    public function markAsShipped(string $trackingNumber = null): void
    {
        $this->update([
            'status' => OrderStatus::SHIPPED->value,
            'shipped_at' => now(),
            'tracking_number' => $trackingNumber,
        ]);

        event(new \App\Events\OrderShipped($this));
    }
}