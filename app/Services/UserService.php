<?php

namespace App\Services;

use App\Domain\MetaKeys;
use App\Domain\ValueObjects\UserId;
use App\Domain\ValueObjects\EmailAddress;
use App\Domain\ValueObjects\PhoneNumber;
use App\Domain\ValueObjects\PlainTextPassword;
use App\Domain\ValueObjects\ReferralCode;
use App\Domain\ValueObjects\ResetToken;
use App\DTO\FullProfileDTO;
use App\DTO\RankDTO;
use App\DTO\SessionUserDTO;
use App\DTO\ShippingAddressDTO;
use App\Events\UserCreated;

use App\Services\ReferralService;
use App\Services\CDPService;
use App\Settings\GeneralSettings;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Config;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;
use Illuminate\Auth\Passwords\PasswordBroker;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Repositories\RegistrationTokenRepository;

/**
 * User Service (Command Bus & Data Fetcher)
 */
final class UserService {
    private array $policy_map = [];
    private RankService $rankService;
    private DataCachingService $dataCachingService;
    private CDPService $cdp_service;
    private ReferralService $referral_service;
    private GeneralSettings $settings;
    private ActionLogService $action_log_service;
    private RegistrationTokenRepository $tokenRepository;

    public function __construct(
        array $policy_map,
        RankService $rankService,
        DataCachingService $dataCachingService,
        CDPService $cdp_service,
        ReferralService $referral_service,
        GeneralSettings $settings,
        ActionLogService $action_log_service
        , RegistrationTokenRepository $tokenRepository
    ) {
        $this->policy_map = $policy_map;
        $this->rankService = $rankService;
        $this->dataCachingService = $dataCachingService;
        $this->cdp_service = $cdp_service;
        $this->referral_service = $referral_service;
        $this->settings = $settings;
        $this->action_log_service = $action_log_service;
        $this->tokenRepository = $tokenRepository;
    }

    public function createUser(
        EmailAddress $email,
        PlainTextPassword $password,
        string $firstName,
        string $lastName,
        ?PhoneNumber $phone = null,
        bool $agreedToTerms = false,
        bool $agreedToMarketing = false,
        ?ReferralCode $referralCode = null
    ): \App\Models\User {
        if (!config('auth.register_enabled', true)) {
            throw new Exception('User registration is currently disabled.', 503);
        }

        if (empty($password->value)) {
            throw new Exception('A password is required.', 400);
        }

        $user = \App\Models\User::create([
            'name' => $firstName . ' ' . $lastName,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email->value,
            'password' => Hash::make($password->value),
            'current_rank_key' => 'member',  // Default to member rank
            'lifetime_points' => 0,          // Default to 0 lifetime points
            'points_balance' => 0,           // Default to 0 points balance
            'meta' => [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'phone_number' => $phone ? (string) $phone : '',
                'marketing_consent' => $agreedToMarketing,
                '_age_gate_confirmed_at' => now()->format('Y-m-d H:i:s'),
                'points_balance' => 0,
                'lifetime_points' => 0,
                'current_rank_key' => 'member',
            ]
        ]);

        // Dispatch the UserCreated event with the richer payload.
        Event::dispatch(new UserCreated($user, $referralCode ? (string)$referralCode : null));
        
        // If referral code was provided, find the referring user and update
        if ($referralCode) {
            $referringUser = \App\Models\User::where('referral_code', $referralCode->value)->first();
            if ($referringUser) {
                $user->update(['referred_by_user_id' => $referringUser->id]);
                
                // Also update the user's meta to store the referring user ID
                $user->update([
                    'meta' => array_merge($user->meta ?: [], [
                        MetaKeys::REFERRED_BY_USER_ID => $referringUser->id,
                    ])
                ]);
            }
        }

        $userIdVO = UserId::fromInt($user->id);
        $this->cdp_service->track($userIdVO, 'user_created', ['signup_method' => 'password', 'referral_code_used' => $referralCode]);

        return $user;
    }
    
    public function get_user_session_data(UserId $userId): \App\Data\SessionData {
        // Try to get from cache first
        $cached = $this->dataCachingService->get(\App\Data\SessionData::class, $userId->toInt());
        if ($cached) {
            return $cached;
        }

        // Get user with rank relationship using Eloquent model
        $user = \App\Models\User::with('rank')->find($userId->toInt());
        if (!$user) {
            throw new Exception("User with ID {$userId->toInt()} not found.");
        }

        $user_meta = $user->meta ?: [];
        
        // Extract data from user model and meta
        $first_name = $user_meta['first_name'] ?? '';
        $last_name = $user_meta['last_name'] ?? '';
        $pointsBalance = $user_meta[MetaKeys::POINTS_BALANCE] ?? (int) $user->points_balance;
        $referral_code = $user_meta[MetaKeys::REFERRAL_CODE] ?? null;
        $rank = $user->rank;

        // Convert Eloquent model to DTO
        $rank_dto = new \App\DTO\RankDTO(
            key: \App\Domain\ValueObjects\RankKey::fromString($user->current_rank_key ?? 'member'),
            name: $rank->name ?? 'Member',
            pointsRequired: \App\Domain\ValueObjects\Points::fromInt($rank->points_required ?? 0),
            pointMultiplier: $rank->point_multiplier ?? 1.0
        );
        
        // Get shipping data from meta directly
        $shipping_data = \App\Data\ShippingAddressData::fromShippingAddressDTO(
            new \App\DTO\ShippingAddressDTO(
                firstName: $user_meta['shipping_first_name'] ?? '',
                lastName: $user_meta['shipping_last_name'] ?? '',
                address1: $user_meta['shipping_address_1'] ?? '',
                city: $user_meta['shipping_city'] ?? '',
                state: $user_meta['shipping_state'] ?? '',
                postcode: $user_meta['shipping_postcode'] ?? ''
            )
        );

        // Create SessionUserDTO as before, extracting values from shipping_data
        $session_dto = new \App\DTO\SessionUserDTO(
            id: $userId,
            firstName: $first_name,
            lastName: $last_name,
            email: \App\Domain\ValueObjects\EmailAddress::fromString($user->email),
            pointsBalance: \App\Domain\ValueObjects\Points::fromInt($pointsBalance),
            rank: $rank_dto,
            shippingAddress: new \App\DTO\ShippingAddressDTO(
                firstName: $shipping_data->firstName,
                lastName: $shipping_data->lastName,
                address1: $shipping_data->address1,
                city: $shipping_data->city,
                state: $shipping_data->state,
                postcode: $shipping_data->postcode
            ),
            referralCode: $referral_code,
            featureFlags: new \stdClass()
        );

        // Convert to SessionData using the fromSessionDto method
        $sessionData = \App\Data\SessionData::fromSessionDto($session_dto);

        // Cache for 1 hour
        $this->dataCachingService->put(\App\Data\SessionData::class, $userId->toInt(), $sessionData, 60);

        return $sessionData;
    }
    
    public function get_current_user_session_data(): \App\Data\SessionData {
        $current_user = auth()->user();
        if (!$current_user) {
            throw new Exception("User not authenticated.", 401);
        }
        return $this->get_user_session_data(UserId::fromInt($current_user->id));
    }
    
    public function get_full_profile_data(UserId $userId): \App\Data\ProfileData {
        // Try to get from cache first
        $cached = $this->dataCachingService->get(\App\Data\ProfileData::class, $userId->toInt());
        if ($cached) {
            return $cached;
        }

        $user = \App\Models\User::find($userId->toInt());
        if (!$user) {
            throw new Exception("User with ID {$userId->toInt()} not found.");
        }

        $user_meta = $user->meta ?: [];

        $custom_fields_definitions = \App\Models\CustomField::all()->toArray();
        $custom_fields_values      = [];
        foreach ($custom_fields_definitions as $field) {
            $key = $field['key'];
            if (isset($user_meta[$key])) {
                $custom_fields_values[$key] = $user_meta[$key];
            }
        }
        
        // Get shipping data from meta directly
        $shipping_data = \App\Data\ShippingAddressData::fromShippingAddressDTO(
            new \App\DTO\ShippingAddressDTO(
                firstName: $user_meta['shipping_first_name'] ?? '',
                lastName: $user_meta['shipping_last_name'] ?? '',
                address1: $user_meta['shipping_address_1'] ?? '',
                city: $user_meta['shipping_city'] ?? '',
                state: $user_meta['shipping_state'] ?? '',
                postcode: $user_meta['shipping_postcode'] ?? ''
            )
        );

        // Get phone number and referral code from user meta, converting to Value Objects
        $phone_meta = $user_meta['phone_number'] ?? null;
        // Get referral code
        $referral_code_meta = $user_meta[MetaKeys::REFERRAL_CODE] ?? null;
        
        // Get first and last name from user meta
        $first_name = $user_meta['first_name'] ?? '';
        $last_name = $user_meta['last_name'] ?? '';
        
        // Create FullProfileDTO as before, extracting values from shipping_data
        $profile_dto = new \App\DTO\FullProfileDTO(
            firstName: $first_name,
            lastName: $last_name,
            phoneNumber: $phone_meta ? PhoneNumber::fromString($phone_meta) : null,
            referralCode: $referral_code_meta ? ReferralCode::fromString($referral_code_meta) : null,
            shippingAddress: new \App\DTO\ShippingAddressDTO(
                firstName: $shipping_data->firstName,
                lastName: $shipping_data->lastName,
                address1: $shipping_data->address1,
                city: $shipping_data->city,
                state: $shipping_data->state,
                postcode: $shipping_data->postcode
            ),
            unlockedAchievementKeys: \App\Models\UserAchievement::where('user_id', $userId->toInt())->pluck('achievement_key')->toArray(),
            customFields: (object) [
                'definitions' => $custom_fields_definitions,
                'values'      => (object) $custom_fields_values,
            ]
        );

        // Convert to ProfileData using the fromProfileDto method
        $profileData = \App\Data\ProfileData::fromProfileDto($profile_dto);

        // Cache for 1 hour
        $this->dataCachingService->put(\App\Data\ProfileData::class, $userId->toInt(), $profileData, 60);

        return $profileData;
    }

    public function get_current_user_full_profile_data(): \App\Data\ProfileData {
        $current_user = auth()->user();
        if (!$current_user) {
            throw new Exception("User not authenticated.", 401);
        }
        return $this->get_full_profile_data(UserId::fromInt($current_user->id));
    }
    
    public function getUserData(UserId $userId): ?\App\Data\UserData
    {
        // Try to get from cache first
        $cached = $this->dataCachingService->get(\App\Data\UserData::class, $userId->toInt());
        if ($cached) {
            return $cached;
        }

        $user = \App\Models\User::find($userId->toInt());
        if (!$user) {
            return null;
        }
        
        $userData = \App\Data\UserData::fromModel($user);

        // Cache for 1 hour
        $this->dataCachingService->put(\App\Data\UserData::class, $userId->toInt(), $userData, 60);

        return $userData;
    }
    
    public function get_current_user_data(): ?\App\Data\UserData
    {
        $current_user = auth()->user();
        if (!$current_user) {
            return null;
        }
        return $this->getUserData(UserId::fromInt($current_user->id));
    }

    public function get_user_dashboard_data(UserId $userId): \App\Data\DashboardData {
        // Try to get from cache first
        $cached = $this->dataCachingService->get(\App\Data\DashboardData::class, $userId->toInt());
        if ($cached) {
            return $cached;
        }

        $user = \App\Models\User::find($userId->toInt());
        $lifetimePoints = 0;
        
        if ($user) {
            $user_meta = $user->meta ?: [];
            $lifetimePoints = (int) ($user_meta[MetaKeys::LIFETIME_POINTS] ?? $user->lifetime_points ?? 0);
        }

        $dashboardData = \App\Data\DashboardData::fromServiceResponse(
            $lifetimePoints
        );

        // Cache for 30 minutes
        $this->dataCachingService->put(\App\Data\DashboardData::class, $userId->toInt(), $dashboardData, 30);

        return $dashboardData;
    }
    
    public function request_password_reset(EmailAddress $email): void {
        // Use Laravel's built-in password reset functionality directly
        $broker = Password::broker();
        $response = $broker->sendResetLink(['email' => $email->value]);

        if ($response === Password::RESET_LINK_SENT) {
            Log::info('Password reset link sent to ' . $email->value);
        } else {
            Log::error('Could not send password reset link to ' . $email->value . '. Response: ' . $response);
        }
    }

    public function perform_password_reset($token, $email, $password): void {
        // Convert to value objects if raw values provided
        $tokenVO = is_string($token) ? \App\Domain\ValueObjects\ResetToken::fromString($token) : $token;
        $emailVO = is_string($email) ? \App\Domain\ValueObjects\EmailAddress::fromString($email) : $email;
        $passwordVO = is_string($password) ? \App\Domain\ValueObjects\PlainTextPassword::fromString($password) : $password;

        // Use Laravel's built-in password reset functionality
        $credentials = [
            'email' => $emailVO->value,
            'password' => $passwordVO->value,
            'password_confirmation' => $passwordVO->value,
            'token' => $tokenVO->value,
        ];

        // Debug logging
        \Log::info('Password reset attempt', [
            'email' => $emailVO->value,
            'token' => $tokenVO->value,
            'user_exists_in_db' => \App\Models\User::where('email', $emailVO->value)->exists(),
            'token_exists_in_db' => DB::table('password_reset_tokens')->where('email', $emailVO->value)->exists()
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
                'email' => $emailVO->value,
                'token' => $token,
                'user_exists_in_db' => \App\Models\User::where('email', $emailVO->value)->exists(),
                'token_exists_in_db' => DB::table('password_reset_tokens')->where('email', $emailVO->value)->exists(),
                'expected_responses' => [
                'PASSWORD_RESET' => Password::PASSWORD_RESET,
                'INVALID_USER' => Password::INVALID_USER,
                'INVALID_TOKEN' => Password::INVALID_TOKEN,
                'THROTTLED' => 'passwords.throttled'
            ]
            ]);
            
            $message = match($response) {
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
        $user = \App\Models\User::where('email', $email)->first();
        
        if (!$user || !\Illuminate\Support\Facades\Hash::check($password, $user->password)) {
            throw new \Illuminate\Auth\AuthenticationException('Invalid credentials');
        }
        
        // Revoke all existing tokens for this user
        $user->tokens()->delete();
        
        // Create a new Sanctum token
        $token = $user->createToken('auth-token')->plainTextToken;
        
        return [
            'token' => $token,
            'user' => $user
        ];
    }
    
    public function updateProfile(\App\Models\User $user, array $data): \App\Models\User
    {
        $user_id = UserId::fromInt($user->id);
        $changed_fields = [];

        $user_meta = $user->meta ?: [];

        // Handle first name and last name
        if (isset($data['firstName'])) {
            $user_meta['first_name'] = trim(strip_tags($data['firstName']));
            $changed_fields[] = 'firstName';
        }
        if (isset($data['lastName'])) {
            $user_meta['last_name'] = trim(strip_tags($data['lastName']));
            $changed_fields[] = 'lastName';
        }
        
        // Update shipping address when firstName or lastName changes
        $shipping_data = [];
        if (isset($data['firstName'])) {
            $shipping_data['firstName'] = trim(strip_tags($data['firstName']));
        }
        if (isset($data['lastName'])) {
            $shipping_data['lastName'] = trim(strip_tags($data['lastName']));
        }
        
        // Also update with any provided shipping address data
        if (isset($data['shippingAddress']) && is_array($data['shippingAddress'])) {
            foreach ($data['shippingAddress'] as $key => $value) {
                if (is_string($value)) {
                    $shipping_data[$key] = trim(strip_tags($value));
                } else {
                    $shipping_data[$key] = $value;
                }
            }
        }
        
        if (count($shipping_data) > 0) {
            $user_meta['shipping_first_name'] = $shipping_data['firstName'] ?? $user_meta['shipping_first_name'] ?? '';
            $user_meta['shipping_last_name'] = $shipping_data['lastName'] ?? $user_meta['shipping_last_name'] ?? '';
            $user_meta['shipping_address_1'] = $shipping_data['address1'] ?? $user_meta['shipping_address_1'] ?? '';
            $user_meta['shipping_city'] = $shipping_data['city'] ?? $user_meta['shipping_city'] ?? '';
            $user_meta['shipping_state'] = $shipping_data['state'] ?? $user_meta['shipping_state'] ?? '';
            $user_meta['shipping_postcode'] = $shipping_data['zip'] ?? $user_meta['shipping_postcode'] ?? '';
            
            // Also set billing details
            $user_meta['billing_first_name'] = $shipping_data['firstName'] ?? $user_meta['billing_first_name'] ?? '';
            $user_meta['billing_last_name'] = $shipping_data['lastName'] ?? $user_meta['billing_last_name'] ?? '';
        }

        if (isset($data['phone'])) {
            $user_meta['phone_number'] = trim(strip_tags($data['phone']));
            $changed_fields[] = 'phone';
        }

        if (isset($data['custom_fields']) && is_array($data['custom_fields'])) {
            foreach ($data['custom_fields'] as $key => $value) {
                $clean_key = preg_replace('/[^a-zA-Z0-9_\-]/', '', $key);
                $user_meta[$clean_key] = trim(strip_tags($value));
                $changed_fields[] = 'custom_' . $clean_key;
            }
        }

        // Update the user's main name field to match first and last name
        $first_name = $user_meta['first_name'] ?? $user->first_name ?? '';
        $last_name = $user_meta['last_name'] ?? $user->last_name ?? '';
        $user_name = trim($first_name . ' ' . $last_name);
        
        $user->update([
            'name' => $user_name,
            'first_name' => $user_meta['first_name'] ?? $user->first_name,
            'last_name' => $user_meta['last_name'] ?? $user->last_name,
            'phone_number' => $user_meta['phone_number'] ?? $user->phone_number,
            'date_of_birth' => $data['date_of_birth'] ?? $user->date_of_birth,
            'shipping_first_name' => $user_meta['shipping_first_name'] ?? $user->shipping_first_name,
            'shipping_last_name' => $user_meta['shipping_last_name'] ?? $user->shipping_last_name,
            'shipping_address_1' => $user_meta['shipping_address_1'] ?? $user->shipping_address_1,
            'shipping_address_2' => $data['shipping_address_2'] ?? $user->shipping_address_2,
            'shipping_city' => $user_meta['shipping_city'] ?? $user->shipping_city,
            'shipping_state' => $user_meta['shipping_state'] ?? $user->shipping_state,
            'shipping_postcode' => $user_meta['shipping_postcode'] ?? $user->shipping_postcode,
            'shipping_country' => $data['shipping_country'] ?? $user->shipping_country,
            'meta' => $user_meta
        ]);

        if (!empty($changed_fields)) {
            $log_meta_data = ['changed_fields' => $changed_fields];
            $this->action_log_service->record($user_id, 'profile_updated', 0, $log_meta_data);
            $this->cdp_service->track($user_id, 'user_profile_updated', $log_meta_data);
        }
        
        return $user->refresh(); // Refresh to get the updated model
    }
    
    public function requestPasswordReset(string $email): void
    {
        // Use Laravel's built-in password reset functionality
        $response = \Illuminate\Support\Facades\Password::sendResetLink(['email' => $email]);
        
        if ($response !== \Illuminate\Support\Facades\Password::RESET_LINK_SENT) {
            throw new Exception('Could not send password reset email');
        }
    }
    
    public function performPasswordReset(string $email, string $password, string $token): void
    {
        $credentials = [
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
            'token' => $token,
        ];

        $response = \Illuminate\Support\Facades\Password::reset($credentials, function ($user, $password) {
            $user->forceFill([
                'password' => \Illuminate\Support\Facades\Hash::make($password),
            ])->save();
        });

        if ($response !== \Illuminate\Support\Facades\Password::PASSWORD_RESET) {
            throw new Exception('Password reset failed');
        }
    }

    /**
     * Register a user using a registration claim token.
     *
     * @param array $data
     * @return array ['token' => string, 'user' => User]
     * @throws \Exception
     */
    public function registerWithToken(array $data): array
    {
        // Prefer delegating to the domain command handler which contains the
        // canonical business flow for claim-based registration. This keeps
        // reward processing and side effects in one place.
        $emailVO = \App\Domain\ValueObjects\EmailAddress::fromString($data['email']);
        $passwordVO = \App\Domain\ValueObjects\PlainTextPassword::fromString($data['password']);
        $firstName = $data['firstName'] ?? ($data['first_name'] ?? '');
        $lastName = $data['lastName'] ?? ($data['last_name'] ?? '');
        $phone = !empty($data['phone']) ? \App\Domain\ValueObjects\PhoneNumber::fromString($data['phone']) : null;
        $agreedToTerms = (bool) ($data['agreedToTerms'] ?? ($data['agreed_to_terms'] ?? false));
        $agreedToMarketing = (bool) ($data['agreedToMarketing'] ?? ($data['agreed_to_marketing'] ?? false));
        $referralCode = !empty($data['referralCode']) ? \App\Domain\ValueObjects\ReferralCode::fromString($data['referralCode']) : null;
        $registrationToken = $data['registration_token'] ?? $data['registrationToken'] ?? null;

        if (empty($registrationToken)) {
            throw new \Exception('registration_token is required', 422);
        }

        // Perform token consumption and user creation in a DB transaction to avoid
        // race conditions where the same token could be consumed concurrently.
        return DB::transaction(function () use (
            $registrationToken,
            $emailVO,
            $passwordVO,
            $firstName,
            $lastName,
            $phone,
            $agreedToTerms,
            $agreedToMarketing,
            $referralCode
        ) {
            // Lookup token record with a FOR UPDATE lock to prevent concurrent consumption.
            $tokenRecord = $this->tokenRepository->findByTokenForUpdate($registrationToken);

            if (!$tokenRecord || $tokenRecord->isUsed()) {
                throw new \Exception('Invalid or expired registration token.', 403);
            }

            $claim_code = $tokenRecord->claim_code;

            // Create the user using the service's canonical createUser method.
            $user = $this->createUser(
                $emailVO,
                $passwordVO,
                $firstName,
                $lastName,
                $phone,
                $agreedToTerms,
                $agreedToMarketing,
                $referralCode
            );

            // Attempt to process the claim code. If there's a product mapping, dispatch
            // the FirstProductScanned event to trigger first-scan listeners. Failures here
            // should not prevent user creation; log and continue.
            try {
                $product = \App\Models\Product::where('reward_code', $claim_code)->first();
                if ($product) {
                    \App\Events\FirstProductScanned::dispatch($user, $product, 0);
                }
            } catch (\Throwable $e) {
                Log::warning('Failed to process claim code after registration: ' . $e->getMessage());
            }

            // Mark the token used so it cannot be reused. This happens inside the transaction.
            try {
                $this->tokenRepository->markUsed($tokenRecord);
            } catch (\Throwable $e) {
                Log::warning('Failed to mark registration token used: ' . $e->getMessage());
            }

            // Return authentication payload
            return $this->login((string) $emailVO->value, $passwordVO->value);
        });
    }
}