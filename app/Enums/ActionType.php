<?php

namespace App\Enums;

enum ActionType: string
{
    case SCAN = 'scan';
    case REDEEM = 'redeem';
    case GRANT_POINTS = 'grant_points';
    case DEDUCT_POINTS = 'deduct_points';
    case ACHIEVEMENT_UNLOCKED = 'achievement_unlocked';
    case PROFILE_UPDATED = 'profile_updated';
    case REFERRAL_BONUS = 'referral_bonus';
}
