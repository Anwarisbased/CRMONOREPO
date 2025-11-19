<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CampaignService;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
    public function __construct(private CampaignService $campaignService) {}

    /**
     * Get the authenticated user's progress in the active scan campaign
     */
    public function progress(Request $request)
    {
        $progress = $this->campaignService->getActiveScanCampaignProgress($request->user());

        if (!$progress) {
            return response()->json(['message' => 'No active campaign found'], 404);
        }

        return $progress;
    }
}