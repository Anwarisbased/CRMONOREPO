<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Data\DashboardData;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private DashboardService $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    /**
     * Get the user dashboard data
     */
    public function __invoke(Request $request)
    {
        $dashboardDataArray = $this->dashboardService->getDashboardData($request->user());
        
        return DashboardData::fromArray($dashboardDataArray);
    }
}