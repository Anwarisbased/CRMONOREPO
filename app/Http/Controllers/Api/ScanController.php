<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RewardCode;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ScanController extends Controller
{
    public function store(Request $request)
    {
        // 1. Validation
        $request->validate([
            'code' => 'required|string|exists:reward_codes,code'
        ]);

        // 2. Find the Code (and lock it to prevent race conditions)
        // Note: RewardCode is a Tenant Model, so this query runs on the tenant DB automatically.
        $code = RewardCode::where('code', $request->code)
            ->lockForUpdate() // Critical for preventing double-claims
            ->first();

        if ($code->is_used) {
            throw ValidationException::withMessages(['code' => 'This code has already been used.']);
        }

        // 3. Execute Logic on the Model
        /** @var \App\Models\TenantUser $user */
        $user = $request->user();
        
        $result = $user->scan($code);

        // 4. Return Response
        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'points_earned' => $result['points_earned'],
            'new_balance' => $user->points_balance,
        ]);
    }
}