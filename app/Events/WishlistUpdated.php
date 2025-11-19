<?php

namespace App\Events;

use App\Models\User;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WishlistUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly Product $product,
        public readonly ?ProductVariant $variant,
        public readonly string $action, // 'added' or 'removed'
        public readonly array $context = [] // Extra snapshot data (price, category name)
    ) {}
}