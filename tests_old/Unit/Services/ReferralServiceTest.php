<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Models\User;
use App\Models\Referral;
use App\Services\ReferralService;
use App\Services\EconomyService;
use App\Repositories\UserRepository;
use App\Events\ReferralInviteeSignedUp;
use App\Events\ReferralConverted;
use App\Jobs\AwardReferralBonus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Mockery;

class ReferralServiceTest extends TestCase
{
    private ReferralService $referralService;
    private UserRepository $userRepository;
    private EconomyService $economyService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->userRepository = Mockery::mock(UserRepository::class);
        $this->economyService = Mockery::mock(EconomyService::class);
        $this->referralService = new ReferralService($this->userRepository, $this->economyService);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_generates_a_unique_referral_code_for_a_user(): void
    {
        // Create user
        $user = User::factory()->create([
            'first_name' => 'John',
            'referral_code' => null,
        ]);

        $code = $this->referralService->generateReferralCodeForUser($user);

        $this->assertNotNull($code);
        $this->assertStringStartsWith('JOH', $code);
        $this->assertEquals($code, $user->fresh()->referral_code);
    }

    public function test_it_establishes_a_pending_referral_link_in_the_database(): void
    {
        Event::fake();
        
        // Create users with unique referral codes
        $referrer = User::factory()->create([
            'first_name' => 'Jane',
            'referral_code' => 'JANETEST' . uniqid(),
        ]);
        
        $invitee = User::factory()->create();

        $this->referralService->establishReferralLink($invitee, $referrer->referral_code);

        $this->assertDatabaseHas('referrals', [
            'referrer_user_id' => $referrer->id,
            'invitee_user_id' => $invitee->id,
            'status' => 'pending',
        ]);
        
        $this->assertEquals($referrer->id, $invitee->fresh()->referred_by_user_id);
        
        Event::assertDispatched(ReferralInviteeSignedUp::class);
    }

    public function test_it_dispatches_referral_invitee_signed_up_event(): void
    {
        Event::fake();
        
        // Create users with unique referral codes
        $referrer = User::factory()->create([
            'first_name' => 'Jane',
            'referral_code' => 'JANETEST' . uniqid(),
        ]);
        
        $invitee = User::factory()->create();

        $this->referralService->establishReferralLink($invitee, $referrer->referral_code);

        Event::assertDispatched(ReferralInviteeSignedUp::class, function ($event) use ($referrer, $invitee) {
            return $event->referrer->id === $referrer->id && $event->invitee->id === $invitee->id;
        });
    }

    public function test_it_correctly_processes_a_conversion(): void
    {
        Queue::fake();
        Event::fake();
        
        // Create users
        $referrer = User::factory()->create();
        $invitee = User::factory()->create();

        // Create a pending referral
        $referral = Referral::create([
            'referrer_user_id' => $referrer->id,
            'invitee_user_id' => $invitee->id,
            'referral_code' => $referrer->referral_code ?? 'REFCODE',
            'status' => 'pending',
        ]);

        $this->referralService->processConversion($invitee);

        $referral = Referral::where('invitee_user_id', $invitee->id)->first();
        $this->assertEquals('converted', $referral->status);
        $this->assertNotNull($referral->converted_at);
        $this->assertEquals(500, $referral->bonus_points_awarded);
        
        Event::assertDispatched(ReferralConverted::class);
    }

    public function test_it_dispatches_a_job_to_award_bonus_points_on_conversion(): void
    {
        Queue::fake();
        Event::fake();
        
        // Create users
        $referrer = User::factory()->create();
        $invitee = User::factory()->create();

        // Create a pending referral
        Referral::create([
            'referrer_user_id' => $referrer->id,
            'invitee_user_id' => $invitee->id,
            'referral_code' => $referrer->referral_code ?? 'REFCODE',
            'status' => 'pending',
        ]);

        $this->referralService->processConversion($invitee);

        Queue::assertPushed(AwardReferralBonus::class, function ($job) use ($referrer, $invitee) {
            return $job->referrer->id === $referrer->id && 
                   $job->invitee->id === $invitee->id && 
                   $job->points === 500;
        });
    }

    public function test_it_does_not_process_conversion_for_a_non_referred_user(): void
    {
        Queue::fake();
        
        $user = User::factory()->create();

        $this->referralService->processConversion($user);

        Queue::assertNotPushed(AwardReferralBonus::class);
    }
}