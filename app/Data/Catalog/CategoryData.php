<?php

namespace App\Data\Catalog;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class CategoryData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public ?string $description = null,
        public ?int $parentId = null,
        public ?int $sortOrder = null,
        public ?bool $isActive = null,
    ) {}

    public static function fromModel(\App\Models\ProductCategory $category): self
    {
        try {
            return new self(
                id: $category->id,
                name: $category->name,
                slug: $category->slug,
                description: $category->description,
                parentId: $category->parent_id,
                sortOrder: $category->sort_order,
                isActive: $category->is_active,
            );
        } catch (\Throwable $e) {
            throw new \App\Exceptions\DataTransformationException(
                \App\Models\ProductCategory::class,
                self::class,
                $e->getMessage()
            );
        }
    }
}
