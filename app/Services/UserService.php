<?php

namespace App\Services;

use App\Domain\MetaKeys;
use App\Enums\ActionType;
use App\Events\UserCreated;
use App\Models\TenantUser;
use App\Repositories\RegistrationTokenRepository;
use App\Settings\GeneralSettings;
use Exception;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * User Service
 * Refactored: Primitives only, no Value Objects.
 */
final class UserService
{
    public function __construct(
        private DataCachingService $dataCachingService,
        private RegistrationTokenRepository $tokenRepository,
        private AddressService $addressService,
        private EconomyService $economyService,
        private ScanService $scanService
    ) {}

    /**
     * Create a new user. Accepts primitives to keep controllers clean.
     */
    public function createUser(
        string $email,
        string $password,
        string $firstName,
        string $lastName,
        ?string $phone = null,
        bool $agreedToTerms = false,
        bool $agreedToMarketing = false,
        ?string $referralCode = null
    ): TenantUser { // Change return type hint
        if (! config('auth.register_enabled', true)) {
            throw new Exception('User registration is currently disabled.', 503);
        }

        $user = TenantUser::create([ // Change Model reference
            'name' => $firstName.' '.$lastName,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'password' => Hash::make($password),
            'phone_number' => $phone,
            'current_rank_key' => 'member',
            'lifetime_points' => 0,
            'points_balance' => 0,
            'meta' => [
                'marketing_consent' => $agreedToMarketing,
                '_age_gate_confirmed_at' => now()->format('Y-m-d H:i:s'),
            ],
        ]);

        // Dispatch Event: Listeners will handle Referral Code Generation, Linking, and CDP Tracking
        Event::dispatch(new UserCreated($user, $referralCode));

        return $user;
    }

    public function get_user_session_data(int $userId): \App\Data\SessionData
    {
        $cacheKey = \App\Data\SessionData::class;
        $cached = $this->dataCachingService->get($cacheKey, $userId);
        if ($cached) return $cached;
        $user = TenantUser::find($userId);
        if (!$user) throw new Exception("User not found");
        $sessionData = \App\Data\SessionData::fromModel($user, $user->defaultAddress ?? null);
        $this->dataCachingService->put($cacheKey, $userId, $sessionData, 60);
        return $sessionData;
    }

    public function get_current_user_session_data(): \App\Data\SessionData
    {
        $current_user = auth()->user();
        if (! $current_user) {
            throw new Exception('User not authenticated.', 401);
        }

        return $this->get_user_session_data($current_user->id);
    }

    public function get_full_profile_data(int $userId): \App\Data\ProfileData
    {
        $user = TenantUser::find($userId);
        return \App\Data\ProfileData::fromModel($user);
    }

    public function get_current_user_full_profile_data(): \App\Data\ProfileData
    {
        $current_user = auth()->user();
        if (! $current_user) {
            throw new Exception('User not authenticated.', 401);
        }

        return $this->get_full_profile_data($current_user->id);
    }

    public function getUserData(int $userId): ?\App\Data\UserData
    {
        // Try to get from cache first
        $cached = $this->dataCachingService->get(\App\Data\UserData::class, $userId);
        if ($cached) {
            return $cached;
        }

        $user = TenantUser::find($userId);
        if (! $user) {
            return null;
        }

        $userData = \App\Data\UserData::fromModel($user);

        // Cache for 1 hour
        $this->dataCachingService->put(\App\Data\UserData::class, $userId, $userData, 60);

        return $userData;
    }

    public function get_current_user_data(): ?\App\Data\UserData
    {
        $current_user = auth()->user();
        if (! $current_user) {
            return null;
        }

        return $this->getUserData($current_user->id);
    }

    public function get_user_dashboard_data(int $userId): \App\Data\DashboardData
    {
        // Try to get from cache first
        $cached = $this->dataCachingService->get(\App\Data\DashboardData::class, $userId);
        if ($cached) {
            return $cached;
        }

        $user = TenantUser::find($userId);
        $lifetimePoints = 0;

        if ($user) {
            $lifetimePoints = (int) $user->lifetime_points;
        }

        // Need to provide full dashboard data structure to DashboardData
        // We need to fetch additional data to construct DashboardData
        $user = TenantUser::find($userId);
        $rankService = app(\App\Services\RankService::class);

        $dashboardData = \App\Data\DashboardData::fromArray([
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'lifetime_points' => $lifetimePoints,
            ],
            'rank_progress' => $rankService->getRankProgressForApi($user),
            'engagement_metrics' => [], // Placeholder - fill in actual engagement metrics
            'recent_activity' => [], // Placeholder - fill in actual recent activities
        ]);

        // Cache for 30 minutes
        $this->dataCachingService->put(\App\Data\DashboardData::class, $userId, $dashboardData, 30);

        return $dashboardData;
    }

    public function request_password_reset(string $email): void
    {
        // Use Laravel's built-in password reset functionality directly
        $broker = Password::broker();
        $response = $broker->sendResetLink(['email' => $email]);

        if ($response === Password::RESET_LINK_SENT) {
            Log::info('Password reset link sent to '.$email);
        } else {
            Log::error('Could not send password reset link to '.$email.'. Response: '.$response);
        }
    }

    public function perform_password_reset(string $token, string $email, string $password): void
    {
        // Use Laravel's built-in password reset functionality
        $credentials = [
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
            'token' => $token,
        ];

        // Debug logging
        \Log::info('Password reset attempt', [
            'email' => $email,
            'token' => $token,
            'user_exists_in_db' => TenantUser::where('email', $email)->exists(),
            'token_exists_in_db' => DB::table('password_reset_tokens')->where('email', $email)->exists(),
        ]);

        $broker = Password::broker();
        $response = $broker->reset($credentials, function ($user, $password) {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        });

        if ($response !== Password::PASSWORD_RESET) {
            // More detailed logging for debugging
            \Log::error('Password reset failed', [
                'response' => $response,
                'email' => $email,
                'token' => $token,
                'user_exists_in_db' => TenantUser::where('email', $email)->exists(),
                'token_exists_in_db' => DB::table('password_reset_tokens')->where('email', $email)->exists(),
                'expected_responses' => [
                    'PASSWORD_RESET' => Password::PASSWORD_RESET,
                    'INVALID_USER' => Password::INVALID_USER,
                    'INVALID_TOKEN' => Password::INVALID_TOKEN,
                    'THROTTLED' => 'passwords.throttled',
                ],
            ]);

            $message = match ($response) {
                Password::INVALID_USER => 'The given email address does not exist.',
                Password::INVALID_TOKEN => 'Your password reset token is invalid or has expired.',
                'passwords.throttled' => 'Too many reset attempts. Please try again later.',
                default => 'Your password reset token is invalid or has expired.'
            };

            throw new HttpException(400, $message);
        } else {
            \Log::info('Password reset succeeded');
        }
    }

    public function login(string $email, string $password): array
    {
        // Find the user by email
        $user = TenantUser::where('email', $email)->first(); // Change to TenantUser

        if (! $user || ! \Illuminate\Support\Facades\Hash::check($password, $user->password)) {
            throw new \Illuminate\Auth\AuthenticationException('Invalid credentials');
        }

        // Revoke all existing tokens for this user
        $user->tokens()->delete();

        // Create a new Sanctum token
        $token = $user->createToken('auth-token')->plainTextToken;

        return [
            'token' => $token,
            'user' => $user,
        ];
    }

    public function updateProfile(TenantUser $user, array $data): TenantUser
    {
        if (isset($data['firstName'])) $user->first_name = $data['firstName'];
        if (isset($data['lastName'])) $user->last_name = $data['lastName'];
        if (isset($data['phone'])) $user->phone_number = $data['phone'];
        $user->save();
        return $user;
    }

    /**
     * Register a user using a registration claim token.
     *
     * @return array ['token' => string, 'user' => User]
     *
     * @throws \Exception
     */
    public function registerWithToken(array $data): array
    {
        $email = $data['email'];
        $password = $data['password'];
        $firstName = $data['firstName'] ?? ($data['first_name'] ?? '');
        $lastName = $data['lastName'] ?? ($data['last_name'] ?? '');
        $phone = $data['phone'] ?? null;
        $agreedToTerms = (bool) ($data['agreedToTerms'] ?? ($data['agreed_to_terms'] ?? false));
        $agreedToMarketing = (bool) ($data['agreedToMarketing'] ?? ($data['agreed_to_marketing'] ?? false));
        $referralCode = $data['referralCode'] ?? null;
        $registrationToken = $data['registration_token'] ?? $data['registrationToken'] ?? null;

        if (empty($registrationToken)) {
            throw new \Exception('registration_token is required', 422);
        }

        return DB::transaction(function () use (
            $registrationToken,
            $email,
            $password,
            $firstName,
            $lastName,
            $phone,
            $agreedToTerms,
            $agreedToMarketing,
            $referralCode
        ) {
            $tokenRecord = $this->tokenRepository->findByTokenForUpdate($registrationToken);

            if (! $tokenRecord || $tokenRecord->isUsed()) {
                throw new \Exception('Invalid or expired registration token.', 403);
            }

            // Create User (Events fire here automatically)
            $user = $this->createUser(
                $data['email'],
                $data['password'],
                $data['firstName'] ?? '',
                $data['lastName'] ?? '',
                $data['phone'] ?? null,
                $data['agreedToTerms'] ?? false,
                $data['agreedToMarketing'] ?? false,
                $data['referralCode'] ?? null
            );

            // Process Claim using ScanService
            try {
                $this->scanService->processScan($user, $tokenRecord->claim_code);
            } catch (\Throwable $e) {
                Log::warning('Failed to process claim code after registration: '.$e->getMessage());
            }

            $this->tokenRepository->markUsed($tokenRecord);

            return $this->login($email, $password);
        });
    }

    public function updateUserAiProfile(int $userId, array $predictions): void
    {
        \App\Models\UserAiProfile::updateOrCreate(
            ['user_id' => $userId],
            [
                'churn_probability' => $predictions['churn_probability'] ?? 0,
                'predicted_lifetime_value' => $predictions['predicted_lifetime_value'] ?? 0,
                'engagement_score' => $predictions['engagement_score'] ?? 0,
                'purchase_probability' => $predictions['purchase_probability'] ?? 0,
                'recommended_segment' => $predictions['recommended_segment'] ?? null,
                'next_best_action' => $predictions['next_best_action'] ?? null,
                'product_affinity_scores' => $predictions['product_affinity_scores'] ?? [],
                'ai_insights' => $predictions, // Store full blob
            ]
        );
    }
}
