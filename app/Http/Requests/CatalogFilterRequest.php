<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CatalogFilterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['nullable', 'string', 'in:reward,good'],
            'category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'category_slug' => ['nullable', 'string', 'exists:product_categories,slug'],
            'sort_by' => ['nullable', 'string', 'in:created_at,updated_at,sort_order,name,points_cost,points_award,points_awarded,msrp_cents'],
            'sort_direction' => ['nullable', 'string', 'in:asc,desc'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'is_featured' => ['nullable', 'boolean'],
            'is_new' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_featured' => $this->is_featured === 'true' || $this->is_featured === '1' || $this->is_featured === true,
            'is_new' => $this->is_new === 'true' || $this->is_new === '1' || $this->is_new === true,
        ]);
    }

    /**
     * Get the validated data, with defaults applied
     */
    public function validated($key = null, $default = null)
    {
        $data = parent::validated();
        
        // Set defaults for optional parameters
        $data['limit'] = $data['limit'] ?? 15;
        $data['sort_by'] = $data['sort_by'] ?? 'sort_order';
        $data['sort_direction'] = $data['sort_direction'] ?? 'asc';
        
        return $data;
    }
}
