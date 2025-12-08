<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TenantUserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            
            // The Economy Stuff
            'points_balance' => (int) $this->points_balance,
            'lifetime_points' => (int) $this->lifetime_points,
            'current_rank' => $this->current_rank_key,
            
            // Growth
            'referral_code' => $this->referral_code,
            
            // State
            'has_received_welcome_gift' => (bool) $this->has_received_welcome_gift,
            
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}