<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TenantUserResource;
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
        // One line. Idiomatic.
        return new TenantUserResource($request->user());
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
