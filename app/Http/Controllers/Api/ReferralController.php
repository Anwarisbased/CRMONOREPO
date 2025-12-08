<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProcessReferralRequest;
use App\Models\Referral;
use App\Services\ReferralService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ReferralController extends Controller
{
    // Removed ReferralNudgeService dependency
    public function __construct(
        private ReferralService $referralService
    ) {}

    public function getMyReferrals(Request $request): JsonResponse
    {
        $referralData = $this->referralService->get_user_referral_data($request->user()->id);
        return response()->json($referralData, 200);
    }

    public function nudgeReferral(Referral $referral): JsonResponse
    {
        Gate::authorize('nudge', $referral);
        // Logic now lives in ReferralService
        $nudgeData = $this->referralService->generateNudgeMessage($referral);
        return response()->json($nudgeData, 200);
    }

    public function processReferral(ProcessReferralRequest $request): JsonResponse
    {
        try {
            $this->referralService->establishReferralLink(
                $request->user(),
                $request->validated()['referral_code']
            );
            return response()->json(['message' => 'Referral processed successfully'], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to process referral'], 400);
        }
    }
}
