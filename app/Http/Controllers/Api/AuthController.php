<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\UserService;
use Illuminate\Http\Request;
use App\Http\Requests\Api\RegisterUserRequest;
use App\Http\Requests\Api\RegisterWithTokenRequest;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RequestPasswordResetRequest;
use App\Http\Requests\Api\PerformPasswordResetRequest;

class AuthController extends Controller
{
    private UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function register(RegisterUserRequest $request)
    {
        $validated = $request->validated();

        // Build domain value objects expected by the service
        $emailVO = \App\Domain\ValueObjects\EmailAddress::fromString($validated['email']);
        $passwordVO = \App\Domain\ValueObjects\PlainTextPassword::fromString($validated['password']);
        $firstName = $validated['first_name'] ?? ($validated['firstName'] ?? '');
        $lastName = $validated['last_name'] ?? ($validated['lastName'] ?? '');
        $phone = !empty($validated['phone']) ? \App\Domain\ValueObjects\PhoneNumber::fromString($validated['phone']) : null;
        $agreedToTerms = (bool) ($validated['agreed_to_terms'] ?? $validated['agreedToTerms'] ?? false);
        $agreedToMarketing = (bool) ($validated['agreed_to_marketing'] ?? $validated['agreedToMarketing'] ?? false);
        $referral = !empty($validated['referral_code_used']) ? \App\Domain\ValueObjects\ReferralCode::fromString($validated['referral_code_used']) : null;

        $user = $this->userService->createUser(
            $emailVO,
            $passwordVO,
            $firstName,
            $lastName,
            $phone,
            $agreedToTerms,
            $agreedToMarketing,
            $referral
        );

        $authData = $this->userService->login($emailVO->value, $validated['password']);

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $authData['token'],
                'user' => $authData['user']
            ],
            'message' => 'User registered successfully'
        ], 201);
    }

    public function login(LoginRequest $request)
    {
        try {
            $authData = $this->userService->login($request->email, $request->password);

            return response()->json([
                'success' => true,
                'data' => [
                    'token' => $authData['token'],
                    'user' => $authData['user']
                ],
                'message' => 'Login successful'
            ], 200);
        } catch (\Exception $e) {
            // Return 401 for invalid credentials (authentication failure)
            return response()->json([
                'message' => 'Invalid credentials'
            ], 401);
        }
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully'
        ], 200);
    }

    public function requestPasswordReset(RequestPasswordResetRequest $request)
    {
        $this->userService->requestPasswordReset($request->email);

        return response()->json([
            'success' => true,
            'message' => 'If an account with that email exists, a password reset link has been sent.'
        ], 200);
    }

    public function performPasswordReset(PerformPasswordResetRequest $request)
    {
        $this->userService->performPasswordReset(
            $request->email,
            $request->password,
            $request->token
        );

        return response()->json([
            'success' => true,
            'message' => 'Your password has been reset successfully. You can now log in with your new password.'
        ], 200);
    }

    public function registerWithToken(RegisterWithTokenRequest $request)
    {
        try {
            $validated = $request->validated();

            $authData = $this->userService->registerWithToken($validated);

            return response()->json([
                'success' => true,
                'data' => [
                    'token' => $authData['token'],
                    'user' => $authData['user']
                ],
                'message' => 'Registration successful'
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $ve) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $ve->errors()
            ], 422);
        } catch (\Exception $e) {
            $status = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 400;
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $status);
        }
    }
}