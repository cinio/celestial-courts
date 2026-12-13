<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_a_customer_and_returns_a_token(): void
    {
        $this->seed(RoleSeeder::class);

        $this->postJson('/api/auth/register', [
            'name' => 'Juan Dela Cruz',
            'email' => 'juan@example.com',
            'phone' => '09171234567',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])
            ->assertCreated()
            ->assertJsonPath('data.user.email', 'juan@example.com')
            ->assertJsonPath('data.user.roles', ['customer'])
            ->assertJsonStructure(['message', 'data' => ['user' => ['id', 'name', 'email', 'phone', 'roles'], 'token']])
            ->assertJsonMissingPath('data.user.password');
    }

    public function test_register_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/auth/register', [
            'name' => 'Someone',
            'email' => 'taken@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_login_returns_user_and_token(): void
    {
        $user = User::factory()->customer()->create(['password' => 'secret123']);

        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.roles', ['customer'])
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_login_with_wrong_password_returns_401(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid email, username or password.');
    }

    public function test_deactivated_user_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create(['password' => 'secret123']);

        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertForbidden()
            ->assertJsonMissingPath('data.token');
    }

    public function test_facility_owner_login_accepts_owners(): void
    {
        $owner = User::factory()->facilityOwner()->create(['password' => 'secret123']);

        $this->postJson('/api/auth/facility-owner/login', ['email' => $owner->email, 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonPath('data.user.roles', ['facility-owner']);
    }

    public function test_facility_owner_login_rejects_customers(): void
    {
        $customer = User::factory()->customer()->create(['password' => 'secret123']);

        $this->postJson('/api/auth/facility-owner/login', ['email' => $customer->email, 'password' => 'secret123'])
            ->assertForbidden()
            ->assertJsonMissingPath('data.token');
    }

    public function test_me_returns_the_current_user(): void
    {
        $user = $this->actingAsCustomer();

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.roles', ['customer']);
    }

    public function test_user_can_update_their_profile(): void
    {
        $user = $this->actingAsCustomer();

        $this->putJson('/api/auth/profile', [
            'name' => 'New Name',
            'email' => 'new@example.com',
            'phone' => '09998887777',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.email', 'new@example.com');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'new@example.com', 'phone' => '09998887777']);
    }

    public function test_profile_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $this->actingAsCustomer();

        $this->putJson('/api/auth/profile', ['name' => 'Me', 'email' => 'taken@example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_user_can_keep_their_own_email_when_updating_profile(): void
    {
        $user = $this->actingAsCustomer();

        $this->putJson('/api/auth/profile', ['name' => 'Same Email', 'email' => $user->email])
            ->assertOk();
    }

    public function test_change_password_requires_the_current_password(): void
    {
        $this->actingAsUser(User::factory()->create(['password' => 'old-password']));

        $this->putJson('/api/auth/password', [
            'current_password' => 'not-it',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');
    }

    public function test_change_password_updates_it_and_signs_out_other_devices(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);
        $user->createToken('other-phone');
        $current = $user->createToken('this-phone')->plainTextToken;

        $this->withToken($current)->putJson('/api/auth/password', [
            'current_password' => 'old-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertOk();

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertSame(['this-phone'], $user->tokens()->pluck('name')->all());
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;

        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        $this->assertSame(0, $user->tokens()->count());
    }
}
