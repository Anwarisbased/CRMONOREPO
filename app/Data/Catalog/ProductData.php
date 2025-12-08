<?php

namespace App\Data\Catalog;

use Illuminate\Support\Facades\Storage;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class ProductData extends Data
{
    public function __construct(
        public int $id,
        public bool $isInStock,
        public string $name,
        public string $sku,
        public ?string $description = null,
        #[MapName('short_description')]
        public ?string $shortDescription = null,
        public int $pointsAward = 0,
        public ?int $pointsCost = null,
        #[MapName('required_rank_key')]
        public ?string $requiredRankKey = null,
        public bool $isActive = false,
        public bool $isFeatured = false,
        public bool $isNew = false,
        #[MapName('category_id')]
        public ?int $categoryId = null,
        public ?CategoryData $category = null,
        public ?string $brand = null,
        #[MapName('strain_type')]
        public ?string $strainType = null,
        #[MapName('thc_content')]
        public ?float $thcContent = null,
        #[MapName('cbd_content')]
        public ?float $cbdContent = null,
        #[MapName('product_form')]
        public ?string $productForm = null,
        #[MapName('marketing_snippet')]
        public ?string $marketingSnippet = null,
        #[MapName('images')]
        public ?array $imageUrls = [],
        public ?array $tags = [],
        #[MapName('sort_order')]
        public ?int $sortOrder = null,
        #[MapName('available_from')]
        public ?string $availableFrom = null,
        #[MapName('available_until')]
        public ?string $availableUntil = null,
        #[MapName('created_at')]
        public ?string $createdAt = null,
        #[MapName('updated_at')]
        public ?string $updatedAt = null,
        #[MapName('meta_data')]
        public ?array $metaData = [],
        public ?EligibilityData $eligibility = null,
        /** @var ProductVariantData[] */
        public array $variants = [],
        // New PIM Fields
        #[MapName('msrp_display')]
        public ?string $msrpDisplay = null,
        #[MapName('fair_market_value_display')]
        public ?string $fairMarketValueDisplay = null,
    ) {}

    /**
     * @param  \App\Models\RewardItem|\App\Models\CommercialGood  $model
     */
    public static function fromModel($model): self
    {
        try {
            if ($model instanceof \App\Models\CommercialGood) {
                return self::fromCommercialGood($model);
            }

            // Default to RewardItem (formerly Product)
            return self::fromRewardItem($model);

        } catch (\Throwable $e) {
            // Fallback for logging what went wrong
            $class = get_class($model);
            throw new \App\Exceptions\DataTransformationException(
                $class,
                self::class,
                $e->getMessage()
            );
        }
    }

    private static function fromCommercialGood(\App\Models\CommercialGood $good): self
    {
        $msrp = $good->msrp_cents ? '$'.number_format($good->msrp_cents / 100, 2) : null;

        return new self(
            id: $good->id,
            isInStock: true,
            name: $good->name,
            sku: $good->sku,
            description: null,
            shortDescription: null,
            pointsAward: $good->points_awarded ?? 0,
            pointsCost: null,
            requiredRankKey: null,
            isActive: $good->is_active,
            isFeatured: false,
            isNew: false,
            categoryId: null,
            category: null,
            brand: null,
            strainType: null,
            thcContent: null,
            cbdContent: null,
            productForm: null,
            marketingSnippet: null,
            imageUrls: [],
            tags: [],
            sortOrder: null,
            availableFrom: null,
            availableUntil: null,
            createdAt: $good->created_at->toIso8601String(),
            updatedAt: $good->updated_at->toIso8601String(),
            metaData: $good->attributes ?? [],
            eligibility: null,
            variants: [],
            msrpDisplay: $msrp,
            fairMarketValueDisplay: null
        );
    }

    private static function fromRewardItem($product): self
    {
        // Handle RewardItem (or legacy Product if passed appropriately)
        // Calculating Fair Market Value display if needed (e.g. from cost_basis or custom field?
        // Request didn't specify source, assume it's calculated or just formatted points for now
        // OR better yet, let's look for a field. CommercialGood has msrp, RewardItem has cost_basis_cents.
        // Let's use cost_basis_cents as "Value" e.g. "$150 Value" if available.

        $fairMarketValue = null;
        if (isset($product->cost_basis_cents) && $product->cost_basis_cents > 0) {
            $fairMarketValue = '$'.number_format($product->cost_basis_cents / 100, 2).' Value';
        }

        return new self(
            id: $product->id,
            isInStock: true, // POD MODE: Force infinite stock
            name: $product->name,
            sku: $product->sku,
            description: $product->description,
            shortDescription: $product->short_description ?? null, // RewardItem might not have this column? Check model.
            pointsAward: $product->points_award ?? 0,
            pointsCost: $product->points_cost,
            requiredRankKey: $product->required_rank_key ?? null,
            isActive: $product->is_active,
            isFeatured: $product->is_featured,
            isNew: $product->is_new,
            categoryId: $product->category_id,
            category: $product->category ? CategoryData::fromModel($product->category) : null,
            brand: $product->brand,
            strainType: $product->strain_type,
            thcContent: $product->thc_content,
            cbdContent: $product->cbd_content,
            productForm: $product->product_form,
            marketingSnippet: $product->marketing_snippet,
            imageUrls: ! empty($product->image_urls)
                ? array_map(fn ($path) => Storage::url($path), $product->image_urls)
                : [],
            tags: $product->tags,
            sortOrder: $product->sort_order,
            availableFrom: $product->available_from,
            availableUntil: $product->available_until,
            createdAt: $product->created_at?->toIso8601String(),
            updatedAt: $product->updated_at?->toIso8601String(),
            metaData: $product->meta_data ?? [],
            eligibility: (isset($product->eligibility) && is_array($product->eligibility))
                ? EligibilityData::fromArray($product->eligibility)
                : null,
            variants: $product->relationLoaded('variants')
                ? $product->variants->map(fn ($v) => ProductVariantData::fromModel($v))->toArray()
                : [],
            msrpDisplay: null,
            fairMarketValueDisplay: $fairMarketValue
        );
    }
}
