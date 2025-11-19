<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class RedeemRewardRequest extends FormRequest
{
    public function authorize(): bool 
    { 
        return true; 
    }

    public function rules(): array
    {
        return [
            'product_id' => 'required|integer',
            'shipping_details.first_name' => 'required|string',
            'shipping_details.last_name' => 'required|string',
            'shipping_details.address_1' => 'required|string',
            'shipping_details.city' => 'required|string',
            'shipping_details.state' => 'required|string',
            'shipping_details.postcode' => 'required|string',
        ];
    }
}