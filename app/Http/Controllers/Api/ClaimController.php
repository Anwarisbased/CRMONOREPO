<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ClaimRequest;
use App\Http\Requests\Api\UnauthenticatedClaimRequest;
use App\Services\EconomyService;
use App\Services\ScanService;
use App\Repositories\RegistrationTokenRepository;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;

class ClaimController extends Controller
{
    public function processClaim(ClaimRequest $request, ScanService $scanService)
    {
        try {
            $user = $request->user();
            $code = $request->validated()['code'];
            $result = $scanService->processScan($user, $code);

            return $result;
        } catch (\Exception $e) {
            // Handle specific error cases
            $message = $e->getMessage();

            // Map specific error messages to appropriate HTTP status codes
            if (strpos($message, 'invalid or has already been used') !== false) {
                return response()->json([
                    'message' => $message
                ], 422); // 422 for validation errors
            }

            if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                return response()->json([
                    'message' => $message
                ], 404); // Not Found for missing products
            }

            // Generic error response
            return response()->json([
                'message' => $message
            ], 400); // Bad Request for other errors
        }
    }

    public function processUnauthenticatedClaim(UnauthenticatedClaimRequest $request, ScanService $scanService)
    {
        // For unauthenticated claims, we need to return a registration token
        // This is typically used for first-time users who scan a code to register
        
        // Validate the code exists and is not used
        $code = $request->validated()['code'];
        
        $rewardCode = \App\Models\RewardCode::where('code', $code)
            ->where('is_used', 0)
            ->select('id', 'sku')
            ->first();
        
        if (!$rewardCode) {
            return response()->json([
                'message' => 'This code is invalid or has already been used.'
            ], 422);
        }

        // Generate a temporary registration token that will be used during registration
        $registrationToken = Str::random(60);

        // Persist the token + claim code in the DB so it survives across workers
        try {
            $repo = app()->make(RegistrationTokenRepository::class);
            $repo->create([
                'token' => $registrationToken,
                'claim_code' => $code,
            ]);
        } catch (\Throwable $e) {
            // Fallback to cache if DB write fails
            Cache::put("unauth_claim_{$registrationToken}", $code, now()->addMinutes(30));
        }

        // Also cache for quick expiry if needed by older code paths
        Cache::put("unauth_claim_{$registrationToken}", $code, now()->addMinutes(30));

        // Return the registration token for the client to use during registration
        return response()->json([
            'status' => 'success',
            'registration_token' => $registrationToken,
            'code' => $code, // Include the code to be used during registration
        ]);
    }
}
