<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'description' => $this->description,
            
            // Logic: Is it a Reward (Cost) or a Good (Earn)?
            'points_cost' => $this->points_cost, // Null if it's a CommercialGood
            'points_award' => $this->points_awarded ?? 0, // 0 if it's a RewardItem
            
            'image_url' => $this->image_url, // Or standard storage url helper
            'is_in_stock' => true, // POD Mode = Always True
        ];
    }
}