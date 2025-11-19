<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * Product Variant Model
 * Represents different variants of a product (sizes, colors, etc.)
 */
class ProductVariant extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'product_id',
        'sku',
        'size',
        'color',
        'material',
        'stock_quantity',
        'points_cost',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_active' => 'boolean',
        'stock_quantity' => 'integer',
        'points_cost' => 'integer',
    ];

    /**
     * Get the product that owns the variant.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the effective points cost for this variant.
     * Returns the variant's points_cost if set, otherwise falls back to the parent product's points_cost.
     */
    public function getEffectivePointsCostAttribute(): int
    {
        if ($this->points_cost !== null) {
            return $this->points_cost;
        }

        return $this->product->points_cost ?? 0;
    }

    /**
     * Get the display name for this variant.
     * Combines size and color with " / " separator.
     */
    public function getDisplayNameAttribute(): string
    {
        $attributes = collect([$this->size, $this->color])
            ->filter()
            ->join(' / ');

        return $attributes ?: 'Default';
    }
}