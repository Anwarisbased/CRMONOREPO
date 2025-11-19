<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use App\Domain\ValueObjects\EmailAddress;
use App\Domain\ValueObjects\PlainTextPassword;
use App\Domain\ValueObjects\PhoneNumber;
use App\Domain\ValueObjects\ReferralCode;

class RegisterWithTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            // Accept both camelCase and snake_case for compatibility
            'firstName' => ['required', 'string', 'max:255'],
            'first_name' => ['sometimes', 'string', 'max:255'],
            'lastName' => ['required', 'string', 'max:255'],
            'last_name' => ['sometimes', 'string', 'max:255'],
            'agreedToTerms' => ['required', 'accepted'],
            'agreed_to_terms' => ['sometimes', 'accepted'],
            // Optional fields that should be preserved and forwarded
            'phone' => ['sometimes', 'nullable', 'string'],
            'referralCode' => ['sometimes', 'nullable', 'string'],
            'referral_code' => ['sometimes', 'nullable', 'string'],
            'agreedToMarketing' => ['sometimes', 'boolean'],
            'agreed_to_marketing' => ['sometimes', 'boolean'],
            'registration_token' => ['required', 'string'],
            'registrationToken' => ['sometimes', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'agreedToTerms.accepted' => 'You must agree to the terms and conditions',
            'registration_token.required' => 'Registration token is required',
        ];
    }

    /**
     * Normalize incoming keys so the rest of the code can rely on camelCase keys.
     * This will copy snake_case keys to their camelCase equivalents when needed.
     */
    protected function prepareForValidation(): void
    {
        $input = $this->all();

        $map = [
            'first_name' => 'firstName',
            'last_name' => 'lastName',
            'agreed_to_terms' => 'agreedToTerms',
            'agreed_to_marketing' => 'agreedToMarketing',
            'referral_code' => 'referralCode',
            'registrationToken' => 'registration_token',
        ];

        foreach ($map as $from => $to) {
            if (array_key_exists($from, $input) && !array_key_exists($to, $input)) {
                $input[$to] = $input[$from];
            }
        }

        // Ensure registration_token is present if registrationToken was sent
        if (empty($input['registration_token']) && !empty($input['registrationToken'])) {
            $input['registration_token'] = $input['registrationToken'];
        }

        $this->replace($input);
    }
}
