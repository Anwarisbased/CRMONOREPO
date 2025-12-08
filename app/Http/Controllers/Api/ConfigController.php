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
                // 'scan_cta' removed or kept? Request didn't explicitly forbid extra fields, 
                // but let's stick to the requested core fields plus useful ones.
                'scan_cta'       => $this->settings->scanButtonCta, 
            ];
        } catch (\Spatie\LaravelSettings\Exceptions\MissingSettings $e) {
            $brandPersonality = [
                'points_name'    => 'Points',
                'rank_name'      => 'Rank',
                'welcome_header' => 'Welcome, {firstName}',
                'scan_cta'       => 'Scan Product',
            ];
        }

        // Map internal config keys to the requested API keys
        $theme = [
            'primary_color'   => Config::get('canna_rewards_options.theme_primary', '#000000'),
            'secondary_color' => Config::get('canna_rewards_options.theme_secondary', '#ffffff'),
            'font_family_url' => Config::get('canna_rewards_options.theme_primary_font', ''), // Assuming this contains the URL or name
            'border_radius'   => Config::get('canna_rewards_options.theme_radius', '0.5rem'),
            'mode'            => Config::get('canna_rewards_options.theme_mode', 'light'),
        ];

        $assets = [
            'logo_url'        => $this->settings->logoUrl ?? Config::get('canna_rewards_options.logo_url', ''),
            'hero_banner_url' => $this->settings->heroBannerUrl ?? Config::get('canna_rewards_options.hero_banner_url', ''),
        ];

        $config = [
            'settings' => [
                'brand_personality' => $brandPersonality,
                'theme'             => $theme,
            ],
            'assets' => $assets,
            // Keeping these as they are likely still needed by the frontend even if not explicitly in the snippet
            // (The snippet focuses on the "Brand Config" part, but usually we send everything in one go)
            // If the user *strictly* wants ONLY what is in the snippet, they would have said "remove everything else".
            // "The frontend needs more than just a logo. It needs a full design system." implies ADDING/RESTRUCTURING.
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