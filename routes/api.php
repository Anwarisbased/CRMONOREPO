<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SessionController;

use App\Http\Controllers\Api\ClaimController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\AddressController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CampaignController;
use App\Http\Controllers\Api\SupportController;

use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\HistoryController;
use App\Http\Controllers\Api\ReferralController;
use App\Http\Controllers\Api\AchievementController;
use App\Http\Controllers\Api\PageController;
use App\Http\Controllers\Api\ConfigController;
use App\Http\Controllers\Api\RankController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\NotificationController;
// --- CONSOLIDATED API (all routes under /api/v1) ---

// --- PUBLIC ROUTES ---
Route::prefix('v1')->group(function () {
    // Unauthenticated claim
    Route::post('/unauthenticated/claim', [ClaimController::class, 'processUnauthenticatedClaim']);

    // Catalog routes
    Route::get('/catalog', [CatalogController::class, 'index']);
    Route::get('/catalog/products', [CatalogController::class, 'index']);
    Route::get('/catalog/products/{id}', [CatalogController::class, 'show']);
    Route::get('/catalog/products/{id}/legacy', [CatalogController::class, 'getProduct']);
    Route::get('/catalog/categories', [CatalogController::class, 'getCategories']);
    Route::get('/catalog/featured', [CatalogController::class, 'getFeaturedProducts']);
    Route::get('/catalog/new', [CatalogController::class, 'getNewProducts']);

    // Pages & Config
    Route::get('/pages/{slug}', [PageController::class, 'getPage']);
    Route::get('/config', [ConfigController::class, 'getAppConfig']);

    // Ranks
    Route::get('/ranks', [RankController::class, 'getRanks']);

    // Support
    Route::post('/support', [SupportController::class, 'submit']);
});

// --- AUTHENTICATION ROUTES ---
Route::prefix('v1/auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/register-with-token', [AuthController::class, 'registerWithToken']);
    Route::post('/request-password-reset', [AuthController::class, 'requestPasswordReset']);
    Route::post('/perform-password-reset', [AuthController::class, 'performPasswordReset']);
});

// --- PROTECTED ROUTES (REQUIRE AUTH) ---
Route::prefix('v1')->middleware('auth:sanctum')->group(function () {
    // Authentication actions
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Session & Profile
    Route::get('/user', [SessionController::class, 'getSessionData']);
    Route::get('/users/me/session', [SessionController::class, 'getSessionData']);

    Route::get('/users/me/profile', [ProfileController::class, 'getProfile']);
    Route::put('/users/me/profile', [ProfileController::class, 'updateProfile']);
    Route::delete('/users/me', [ProfileController::class, 'requestAccountDeletion']);

    // Addresses
    Route::apiResource('users/me/addresses', \App\Http\Controllers\Api\AddressController::class)->except(['show']);

    // Cart
    Route::get('/cart', [\App\Http\Controllers\Api\CartController::class, 'index']);
    Route::post('/cart/items', [\App\Http\Controllers\Api\CartController::class, 'store']);
    Route::put('/cart/items/{itemId}', [\App\Http\Controllers\Api\CartController::class, 'update']);
    Route::delete('/cart/items/{itemId}', [\App\Http\Controllers\Api\CartController::class, 'destroy']);

    // User Data
    Route::get('/users/me/history', HistoryController::class);
    Route::get('/users/me/dashboard', DashboardController::class);

    // Rank Progression
    Route::get('/users/me/rank', [RankController::class, 'getMyRank']);
    Route::get('/users/{id}/rank', [RankController::class, 'getUserRank']);

    // Actions (Rate Limited to prevent double-tap crashes)
    Route::middleware(['throttle:10,1'])->group(function () {
        Route::post('/actions/claim', [ClaimController::class, 'processClaim']);
        Route::post('/actions/redeem', [App\Http\Controllers\Api\RedemptionController::class, 'redeem']);
        Route::post('/users/me/referrals/process', [ReferralController::class, 'processReferral']);
        Route::post('/scan', [App\Http\Controllers\Api\ScanController::class, 'store']);
    });

    // Referrals
    Route::get('/users/me/referrals', [ReferralController::class, 'getMyReferrals']);
    Route::post('/referrals/{referral}/nudge', [ReferralController::class, 'nudgeReferral'])->name('referrals.nudge');

    // Orders
    Route::get('/orders', [App\Http\Controllers\Api\OrderController::class, 'index']);
    Route::get('/orders/{order}', [App\Http\Controllers\Api\OrderController::class, 'show']);
    Route::get('/orders/{order}/tracking', [App\Http\Controllers\Api\OrderController::class, 'tracking']);

    // Gamification (user-scoped)
    Route::get('/users/me/achievements', [AchievementController::class, 'index']);
    Route::get('/users/me/achievements/unlocked', [AchievementController::class, 'userAchievements']);
    Route::get('/users/me/achievements/locked', [AchievementController::class, 'userLockedAchievements']);
    Route::get('/users/me/achievements/progress', [AchievementController::class, 'userProgress']);

    // Campaigns
    Route::get('/campaigns/active/progress', [CampaignController::class, 'progress']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/settings', [NotificationController::class, 'getSettings']);
    Route::put('/notifications/settings', [NotificationController::class, 'updateSettings']);
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

    // Wishlist
    Route::get('/wishlist', [\App\Http\Controllers\Api\WishlistController::class, 'index']);
    Route::post('/wishlist/toggle', [\App\Http\Controllers\Api\WishlistController::class, 'toggle']);
    Route::get('/wishlist/check/{productId}', [\App\Http\Controllers\Api\WishlistController::class, 'check']);
});