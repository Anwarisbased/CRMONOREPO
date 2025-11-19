<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool 
    { 
        return true; 
    }

    public function rules(): array
    {
        return [
            'first_name' => ['sometimes', 'required', 'string', 'max:255'],
            'last_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'phone_number' => ['sometimes', 'nullable', 'string', 'max:20'],
            'date_of_birth' => ['sometimes', 'nullable', 'date'],
            'shipping_first_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'shipping_last_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'shipping_address_1' => ['sometimes', 'nullable', 'string', 'max:255'],
            'shipping_address_2' => ['sometimes', 'nullable', 'string', 'max:255'],
            'shipping_city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'shipping_state' => ['sometimes', 'nullable', 'string', 'max:100'],
            'shipping_postcode' => ['sometimes', 'nullable', 'string', 'max:20'],
            'shipping_country' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }
}