<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\UserService;
use Illuminate\Http\Request;

/**
 * Session Controller
 * Refactored: Primitives only, no Value Objects.
 *
 * This controller handles user session data.
 *
 * All responses follow the format:
 * {
 *   "success": true,
 *   "data": { ... }
 * }
 */
class SessionController extends Controller
{
    public function getSessionData(Request $request)
    {
        $userService = app(UserService::class);
        $userId = $request->user()->id;

        // Gets the final Data object directly from the service
        // Pass primitive int
        $sessionData = $userService->get_user_session_data($userId);

        // Return it directly. Spatie/laravel-data handles the JSON response.
        return $sessionData;
    }

    public function logout(Request $request)
    {
        // Revoke the token that was used to authenticate this request
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Successfully logged out'
        ]);
    }
}
