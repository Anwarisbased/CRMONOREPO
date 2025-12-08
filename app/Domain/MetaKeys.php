<?php
namespace App\Domain;

final class MetaKeys {
    // User Meta
    // Note: points_balance, lifetime_points, current_rank_key, and referral_code 
    // have been migrated to dedicated database columns on the users table.
    
    const REFERRED_BY_USER_ID = '_canna_referred_by_user_id';
    
    // Product Meta
    const POINTS_AWARD       = 'points_award';
    const POINTS_COST        = 'points_cost';
    const REQUIRED_RANK      = '_required_rank';
    
    // Option Keys
    const MAIN_OPTIONS       = 'canna_rewards_options';
}