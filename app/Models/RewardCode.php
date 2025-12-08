<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $code
 * @property string|null $sku
 * @property string|null $batch_id
 * @property bool $is_used
 * @property int|null $user_id
 * @property int|null $commercial_good_id
 * @property int|null $product_id
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class RewardCode extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'code',
        'sku',
        'batch_id',
        'is_used',
        'user_id',
        'commercial_good_id',
        'product_id',
    ];
    
    protected $casts = [
        'is_used' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
    
    /**
     * The user who claimed this reward code
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    
    /**
     * The commercial good associated with this reward code
     */
    public function commercialGood(): BelongsTo
    {
        return $this->belongsTo(CommercialGood::class);
    }
}
