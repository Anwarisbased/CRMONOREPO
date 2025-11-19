<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Settings\GeneralSettings;
use App\Services\RankService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;

class ConfigController extends Controller
{
    public function __construct(private GeneralSettings $settings, private RankService $rankService) {}

    public function getAppConfig()
    {
        try {
            $brandPersonality = [
                'points_name'    => $this->settings->pointsName,
                'rank_name'      => $this->settings->rankName,
                'welcome_header' => $this->settings->welcomeHeaderText,
                'scan_cta'       => $this->settings->scanButtonCta,
            ];
        } catch (\Spatie\LaravelSettings\Exceptions\MissingSettings $e) {
            // If settings don't exist, return default values
            $brandPersonality = [
                'points_name'    => 'Points',
                'rank_name'      => 'Rank',
                'welcome_header' => 'Welcome, {firstName}',
                'scan_cta'       => 'Scan Product',
            ];
        }

        $config = [
            'settings'         => [
                'brand_personality' => $brandPersonality,
                'theme'             => [
                    'primaryFont'        => Config::get('canna_rewards_options.theme_primary_font', null),
                    'radius'             => Config::get('canna_rewards_options.theme_radius', null),
                    'background'         => Config::get('canna_rewards_options.theme_background', null),
                    'foreground'         => Config::get('canna_rewards_options.theme_foreground', null),
                    'card'               => Config::get('canna_rewards_options.theme_card', null),
                    'primary'            => Config::get('canna_rewards_options.theme_primary', null),
                    'primary-foreground' => Config::get('canna_rewards_options.theme_primary_foreground', null),
                    'secondary'          => Config::get('canna_rewards_options.theme_secondary', null),
                    'destructive'        => Config::get('canna_rewards_options.theme_destructive', null),
                ],
            ],
            'all_ranks'        => $this->getAllRanks(),
            'all_achievements' => $this->getAllAchievements(),
        ];

        return response()->json($config);
    }
    
    private function getAllRanks(): array
    {
        $rank_dtos = $this->rankService->getRankStructure();
        $ranks_for_api = [];
        foreach ($rank_dtos as $dto) {
            $rank_array = (array) $dto;
            $rank_array['benefits'] = [];
            $ranks_for_api[(string)$dto->key] = $rank_array;
        }
        return $ranks_for_api;
    }
    
    private function getAllAchievements(): array
    {
        $cache_key = 'canna_all_achievements_v2';
        $cached_achievements = Cache::get($cache_key);
        
        if (is_array($cached_achievements)) {
            return $cached_achievements;
        }

        $achievements = \App\Models\Achievement::active()->get()->toArray();
        
        Cache::put($cache_key, $achievements, 12 * 60 * 60); // 12 hours in seconds
        return $achievements;
    }
}