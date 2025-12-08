<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Data\AchievementData;
use App\Models\User;
use App\Models\Achievement;
use App\Services\AchievementProgressService;
use Illuminate\Http\Request;

class AchievementController extends Controller
{
    protected $achievementProgressService;

    public function __construct(AchievementProgressService $achievementProgressService)
    {
        $this->achievementProgressService = $achievementProgressService;
    }

    public function index(Request $request)
    {
        $achievements = Achievement::active()->orderBy('sort_order')->get();
        return AchievementData::collect($achievements);
    }

    public function userAchievements(Request $request)
    {
        $user = $request->user();
        return AchievementData::collect($user->unlockedAchievements);
    }

    public function userLockedAchievements(Request $request)
    {
        $user = $request->user();
        $unlockedKeys = $user->unlockedAchievements()->pluck('achievements.achievement_key');
        
        $locked = Achievement::active()
            ->whereNotIn('achievement_key', $unlockedKeys)
            ->orderBy('sort_order')
            ->get();
            
        return AchievementData::collect($locked);
    }

    public function userProgress(Request $request)
    {
        $user = $request->user();
        
        $progress = $this->achievementProgressService->getUserOverallProgress($user);
        
        return response()->json($progress);
    }
}