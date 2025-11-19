<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class RegisterUserRequest extends FormRequest
{
    public function authorize(): bool 
    { 
        return true; 
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'], // Consider adding more rules like Password::defaults()
            'agreed_to_terms' => ['required', 'accepted'],
            'referral_code_used' => ['nullable', 'string', 'exists:users,referral_code'],
        ];
    }
    
    public function messages(): array
    {
        return [
            'email.unique' => 'An account with that email already exists.',
            'agreed_to_terms.accepted' => 'The agreed to terms field must be accepted.',
            'agreed_to_terms.required' => 'The agreed to terms field is required.',
        ];
    }
}