<?php

namespace App\Events;

use App\Models\ProductVariant;
use App\Models\RewardItem;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WishlistUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly RewardItem $product,
        public readonly ?ProductVariant $variant,
        public readonly string $action, // 'added' or 'removed'
        public readonly array $context = [] // Extra snapshot data (price, category name)
    ) {}
}
