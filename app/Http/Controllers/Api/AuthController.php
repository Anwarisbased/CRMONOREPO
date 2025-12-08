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

        // Primitives passed directly
        $user = $this->userService->createUser(
            $validated['email'],
            $validated['password'],
            $validated['first_name'],
            $validated['last_name'] ?? '',
            $validated['phone'] ?? null,
            (bool) ($validated['agreed_to_terms']),
            (bool) ($validated['agreed_to_marketing'] ?? false),
            $validated['referral_code_used'] ?? null
        );

        $authData = $this->userService->login($validated['email'], $validated['password']);

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $authData['token'],
                'user' => $authData['user']->refresh()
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
        $user = $request->user();
        
        // Only delete if it's a real database token (Mobile/API), not a cookie session
        if ($user->currentAccessToken() && !($user->currentAccessToken() instanceof \Laravel\Sanctum\TransientToken)) {
            $user->currentAccessToken()->delete();
        }
        
        // For cookie-based sessions, the guard handles the logout via session invalidation
        if (auth()->guard('web')->check()) {
            auth()->guard('web')->logout();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully'
        ], 200);
    }

    public function requestPasswordReset(RequestPasswordResetRequest $request)
    {
        // Use getter that returns primitive string
        $this->userService->request_password_reset($request->getEmail());
        return response()->json(['success' => true, 'message' => 'Password reset link sent.']);
    }

    public function performPasswordReset(PerformPasswordResetRequest $request)
    {
        // Use getters that return primitive strings
        $this->userService->perform_password_reset(
            $request->getToken(),
            $request->getEmail(),
            $request->getNewPassword()
        );
        return response()->json(['success' => true, 'message' => 'Password reset successfully.']);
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