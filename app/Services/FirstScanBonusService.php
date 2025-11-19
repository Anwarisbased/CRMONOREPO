<?php
namespace App\Services;

use App\Domain\ValueObjects\UserId;
use App\Models\User;
use App\Models\Product;
use App\Settings\GeneralSettings;

final class FirstScanBonusService {
    public function __construct(
        private GeneralSettings $settings,
        private RedemptionService $redemptionService
    ) {}

    public function awardWelcomeGift(User $user): void {
        \Illuminate\Support\Facades\Log::info('FirstScanBonusService.awardWelcomeGift called', [
            'user_id' => $user->id,
        ]);
        
        $welcome_reward_id = $this->settings->welcomeRewardProductId;
        \Illuminate\Support\Facades\Log::info('FirstScanBonusService: Welcome reward ID', [
            'welcome_reward_id' => $welcome_reward_id
        ]);
        if ($welcome_reward_id > 0) {
            // Use the RedemptionService to process the welcome gift redemption.
            // Pass null for shipping details to indicate that the user's default
            // shipping address should be used.
            $this->redemptionService->processRedemption($user, $welcome_reward_id, null);
        }
    }
}