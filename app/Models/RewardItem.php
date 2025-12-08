<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property string $sku
 * @property string|null $pod_sku
 * @property string|null $image_url
 * @property int $points_cost
 * @property int|null $cost_basis_cents
 * @property bool $is_active
 * @property bool $is_featured
 * @property bool $is_new
 * @property int|null $category_id
 * @property string|null $brand
 * @property string|null $strain_type
 * @property string|null $thc_content
 * @property string|null $product_form
 * @property string|null $marketing_snippet
 * @property array|null $image_urls
 * @property array|null $tags
 * @property int|null $sort_order
 * @property string|null $available_from
 * @property string|null $available_until
 * @property array|null $meta_data
 * @property array|null $eligibility
 * @property string|null $display_name
 * @property int|null $effective_points_cost
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property-read \App\Models\ProductCategory|null $category
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ProductVariant> $variants
 */
class RewardItem extends Model
{
    use HasFactory;

    protected $table = 'reward_items';

    protected $fillable = [
        'name',
        'description',
        'sku',
        'pod_sku',
        'image_url',
        'points_cost',
        'cost_basis_cents',
        'is_active',
        'is_featured',
        'is_new',
        'category_id',
        'brand',
        'strain_type',
        'thc_content',
        'product_form',
        'marketing_snippet',
        'image_urls',
        'tags',
        'sort_order',
        'available_from',
        'available_until',
    ];
    
    protected $casts = [
        'points_award' => 'integer',
        'points_cost' => 'integer',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'is_new' => 'boolean',
        'image_urls' => 'array',
        'tags' => 'array',
        'available_from' => 'datetime',
        'available_until' => 'datetime',
        'thc_content' => 'float',
        'cbd_content' => 'float',
    ];
    
    // Relationships
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class);
    }
    
    // Scopes
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('available_from')
                  ->orWhere('available_from', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('available_until')
                  ->orWhere('available_until', '>=', now());
            });
    }
    
    public function scopeRewardable(Builder $query): Builder
    {
        return $query->where('points_cost', '>', 0);
    }
    
    public function scopeByCategory(Builder $query, $categoryId): Builder
    {
        return $query->where('category_id', $categoryId);
    }
    
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }
    
    public function scopeNew(Builder $query): Builder
    {
        return $query->where('is_new', true);
    }
    
    // Relationships
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get the product's variants (sizes, colors, etc.).
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class, 'product_id');
    }
    
    // Methods
    public function isInStock(): bool
    {
        // POD MODE: Always in stock
        return true;
    }
    
    public function isAvailable(): bool
    {
        return $this->is_active && 
               (!$this->available_from || $this->available_from <= now()) &&
               (!$this->available_until || $this->available_until >= now());
    }
}
