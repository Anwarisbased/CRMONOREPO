<?php

namespace Tests\Feature\Services;

use App\Domain\ValueObjects\EmailAddress;
use App\Domain\ValueObjects\PlainTextPassword;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserServiceRefactorTest extends TestCase
{
    use RefreshDatabase;

    protected UserService $userService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userService = app(UserService::class);
    }

    #[Test]
    public function it_creates_a_user_correctly(): void
    {
        Event::fake(); // Fake events to prevent external service calls during testing

        $email = EmailAddress::fromString('test@example.com');
        $password = PlainTextPassword::fromString('password123');
        $firstName = 'John';
        $lastName = 'Doe';

        $user = $this->userService->createUser($email, $password, $firstName, $lastName);

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'first_name' => 'John',
            'last_name' => 'Doe',
        ]);

        $this->assertNotNull($user->id);
        $this->assertEquals('John Doe', $user->name);
        $this->assertEquals(0, $user->points_balance);
        $this->assertEquals('member', $user->current_rank_key);
        
        $meta = $user->meta;
        $this->assertNotNull($meta);
        $this->assertEquals('John', $meta['first_name']);
        $this->assertEquals('Doe', $meta['last_name']);
        $this->assertEquals(0, $meta['points_balance']);
        $this->assertEquals('member', $meta['current_rank_key']);
    }

    #[Test]
    public function it_updates_a_user_profile_correctly(): void
    {
        Event::fake(); // Fake events to prevent external service calls during testing

        $user = User::factory()->create([
            'first_name' => 'Original',
            'last_name' => 'Name',
            'meta' => [
                'first_name' => 'Original',
                'last_name' => 'Name',
            ]
        ]);

        $updatedData = [
            'firstName' => 'Updated',
            'lastName' => 'Profile',
            'phone' => '123-456-7890',
            'date_of_birth' => '1990-01-01',
            'shippingAddress' => [
                'firstName' => 'Updated',
                'lastName' => 'Profile',
                'address1' => '123 Main St',
                'city' => 'Anytown',
                'state' => 'CA',
                'zip' => '12345'
            ],
            'custom_fields' => [
                'favorite_color' => 'blue',
                'newsletter_subscribed' => 'yes'
            ]
        ];

        $updatedUser = $this->userService->updateProfile($user, $updatedData);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Profile',
            'first_name' => 'Updated',
            'last_name' => 'Profile',
            'phone_number' => '123-456-7890',
            'date_of_birth' => '1990-01-01',
        ]);

        $meta = $updatedUser->meta;
        $this->assertEquals('Updated', $meta['first_name']);
        $this->assertEquals('Profile', $meta['last_name']);
        $this->assertEquals('123-456-7890', $meta['phone_number']);
        $this->assertEquals('Updated', $meta['shipping_first_name']);
        $this->assertEquals('Profile', $meta['shipping_last_name']);
        $this->assertEquals('123 Main St', $meta['shipping_address_1']);
        $this->assertEquals('Anytown', $meta['shipping_city']);
        $this->assertEquals('CA', $meta['shipping_state']);
        $this->assertEquals('12345', $meta['shipping_postcode']);
        $this->assertEquals('blue', $meta['favorite_color']);
        $this->assertEquals('yes', $meta['newsletter_subscribed']);
    }

    #[Test]
    public function it_retrieves_custom_field_definitions_without_repository(): void
    {
        // Create a sample CustomField in the database
        \App\Models\CustomField::factory()->create([
            'key' => 'favorite_strain',
            'label' => 'Favorite Strain'
        ]);

        // Create a test user
        $user = User::factory()->create();

        // Call the UserService method
        $profileData = app(UserService::class)->get_full_profile_data(
            \App\Domain\ValueObjects\UserId::fromInt($user->id)
        );

        // Assert that the custom fields definitions contain the expected field
        $customFields = $profileData->customFields;
        $definitions = $customFields['definitions'] ?? [];

        $this->assertIsArray($definitions);
        
        // Check if the favorite_strain field definition exists in the retrieved data
        $foundFavoriteStrain = false;
        foreach ($definitions as $definition) {
            if (isset($definition['key']) && $definition['key'] === 'favorite_strain') {
                $foundFavoriteStrain = true;
                break;
            }
        }
        
        $this->assertTrue($foundFavoriteStrain, 'The favorite_strain custom field definition should be present');
    }
}