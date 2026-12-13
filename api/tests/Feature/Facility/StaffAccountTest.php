<?php

namespace Tests\Feature\Facility;

use App\Enums\UserRole;
use App\Models\Facility;
use App\Models\FacilityStaff;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Staff accounts that a facility owner creates with a username (no email),
 * and what the owner may do with them afterwards.
 */
class StaffAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_owner_can_create_a_staff_account_with_a_username_and_no_email(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);

        $this->postJson("/api/facilities/{$facility->id}/staff", [
            'name' => 'Juan Dela Cruz',
            'username' => '  Juan.Front-Desk ',
            'password' => 'secret123',
            'phone' => '09171234567',
            'position' => 'Front desk',
            'permissions' => ['check-in'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.user.name', 'Juan Dela Cruz')
            ->assertJsonPath('data.user.username', 'juan.front-desk')
            ->assertJsonPath('data.user.email', null)
            ->assertJsonPath('data.account_managed', true)
            ->assertJsonPath('data.permissions', ['check-in']);

        $user = User::where('username', 'juan.front-desk')->firstOrFail();
        $this->assertNull($user->email);
        $this->assertSame($owner->id, $user->created_by);
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->hasRole('facility-staff'));
        $this->assertFalse($user->hasRole('customer'), 'a staff-only account is not a customer');
    }

    public function test_a_created_staff_account_signs_in_with_its_username(): void
    {
        $facility = $this->facilityOwnedBy(User::factory()->facilityOwner()->create());
        $this->staffAccountAt($facility, 'maria.cebu', 'secret123');

        $this->postJson('/api/auth/login', ['login' => 'Maria.Cebu', 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonPath('data.user.username', 'maria.cebu')
            ->assertJsonStructure(['data' => ['token']]);

        $this->postJson('/api/auth/login', ['login' => 'maria.cebu', 'password' => 'wrong-password'])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid email, username or password.');

        $this->postJson('/api/auth/facility-owner/login', ['login' => 'maria.cebu', 'password' => 'secret123'])
            ->assertOk();
    }

    public function test_login_accepts_an_email_in_the_login_field_and_still_accepts_email(): void
    {
        User::factory()->customer()->create(['email' => 'ana@example.com', 'password' => 'secret123']);

        $this->postJson('/api/auth/login', ['login' => 'ana@example.com', 'password' => 'secret123'])->assertOk();
        $this->postJson('/api/auth/login', ['email' => 'ana@example.com', 'password' => 'secret123'])->assertOk();
        $this->postJson('/api/auth/login', ['password' => 'secret123'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['login', 'email']);
    }

    public function test_creating_a_staff_account_validates_the_username(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $url = "/api/facilities/{$facility->id}/staff";
        User::factory()->create(['username' => 'taken']);

        $valid = ['name' => 'Juan', 'username' => 'juan', 'password' => 'secret123'];

        $this->postJson($url, [...$valid, 'username' => 'taken'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.username.0', 'This username is already taken.');

        $this->postJson($url, [...$valid, 'username' => 'juan@cebu'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('username');

        $this->postJson($url, [...$valid, 'username' => 'ju'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('username');

        $this->postJson($url, ['username' => 'juan'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'password']);

        $this->postJson($url, [...$valid, 'password' => 'short'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->postJson($url, [...$valid, 'email' => 'someone@example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseMissing('users', ['username' => 'juan']);
    }

    public function test_only_the_owner_can_create_staff_accounts(): void
    {
        $facility = $this->someoneElsesFacility();
        $body = ['name' => 'Juan', 'username' => 'juan', 'password' => 'secret123'];

        $this->actingAsOwner();
        $this->postJson("/api/facilities/{$facility->id}/staff", $body)->assertForbidden();

        $this->actingAsCustomer();
        $this->postJson("/api/facilities/{$facility->id}/staff", $body)->assertForbidden();

        $this->assertDatabaseMissing('users', ['username' => 'juan']);
    }

    public function test_an_account_an_admin_creates_belongs_to_the_facility_owner(): void
    {
        $owner = User::factory()->facilityOwner()->create();
        $facility = $this->facilityOwnedBy($owner);
        $this->actingAsAdmin();

        $this->postJson("/api/facilities/{$facility->id}/staff", ['name' => 'Juan', 'username' => 'juan', 'password' => 'secret123'])
            ->assertCreated();

        $this->assertSame($owner->id, User::where('username', 'juan')->value('created_by'));
    }

    public function test_owner_can_edit_the_details_of_an_account_they_created(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $staff = $this->staffAccountAt($facility, 'juan');
        User::factory()->create(['username' => 'taken']);
        $url = "/api/facilities/{$facility->id}/staff/{$staff->id}";

        $this->putJson($url, ['name' => 'Juan D.', 'username' => 'juan.d', 'phone' => '0917', 'position' => 'Coach'])
            ->assertOk()
            ->assertJsonPath('data.user.name', 'Juan D.')
            ->assertJsonPath('data.user.username', 'juan.d')
            ->assertJsonPath('data.user.phone', '0917')
            ->assertJsonPath('data.position', 'Coach');

        $this->putJson($url, ['username' => 'juan.d'])->assertOk(); // keeping their own username

        $this->putJson($url, ['username' => 'taken'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('username');
    }

    public function test_owner_cannot_edit_the_details_of_someone_who_registered_themselves(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $person = User::factory()->customer()->create(['name' => 'Ana']);
        $staff = FacilityStaff::factory()->for($facility)->for($person)->create();

        $this->putJson("/api/facilities/{$facility->id}/staff/{$staff->id}", ['name' => 'Someone else'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'This person manages their own account details.');

        $this->getJson("/api/facilities/{$facility->id}/staff/{$staff->id}")
            ->assertJsonPath('data.account_managed', false);

        $this->assertSame('Ana', $person->fresh()->name);
    }

    public function test_owner_can_reset_the_password_of_an_account_they_created(): void
    {
        $facility = $this->facilityOwnedBy($owner = User::factory()->facilityOwner()->create());
        $staff = $this->staffAccountAt($facility, 'juan', 'old-password');
        $this->postJson('/api/auth/login', ['login' => 'juan', 'password' => 'old-password'])->assertOk();
        $this->assertSame(1, $staff->user->tokens()->count());

        $this->actingAsUser($owner);
        $url = "/api/facilities/{$facility->id}/staff/{$staff->id}/password";

        $this->putJson($url, ['password' => 'new-password', 'password_confirmation' => 'different'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->putJson($url, ['password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertOk()
            ->assertJsonPath('message', 'Password reset successfully.');

        $user = $staff->user->fresh();
        $this->assertTrue(Hash::check('new-password', $user->password));
        $this->assertSame(0, $user->tokens()->count(), 'signed out everywhere');
    }

    public function test_password_reset_is_refused_for_accounts_the_owner_did_not_create(): void
    {
        $owner = User::factory()->facilityOwner()->create();
        $facility = $this->facilityOwnedBy($owner);
        $registered = FacilityStaff::factory()->for($facility)->for(User::factory()->customer()->create(['password' => 'their-own']))->create();
        $created = $this->staffAccountAt($facility, 'juan');
        $body = ['password' => 'new-password', 'password_confirmation' => 'new-password'];

        // A person who registered themselves keeps control of their password.
        $this->actingAsUser($owner);
        $this->putJson("/api/facilities/{$facility->id}/staff/{$registered->id}/password", $body)->assertForbidden();
        $this->assertTrue(Hash::check('their-own', $registered->user->fresh()->password));

        // Another owner, and the staff themselves, cannot use the owner's reset.
        $this->actingAsOwner();
        $this->putJson("/api/facilities/{$facility->id}/staff/{$created->id}/password", $body)->assertForbidden();

        $this->actingAsUser($created->user);
        $this->putJson("/api/facilities/{$facility->id}/staff/{$created->id}/password", $body)->assertForbidden();

        // The staff id must belong to the facility in the URL.
        $this->actingAsUser($owner);
        $elsewhere = $this->staffAccountAt($this->someoneElsesFacility(), 'maria');
        $this->putJson("/api/facilities/{$facility->id}/staff/{$elsewhere->id}/password", $body)->assertNotFound();
    }

    public function test_removing_a_created_account_from_its_last_facility_deactivates_it(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $created = $this->staffAccountAt($facility, 'juan', 'secret123');
        $registered = FacilityStaff::factory()->for($facility)->for(User::factory()->customer()->create())->create();

        $this->deleteJson("/api/facilities/{$facility->id}/staff/{$created->id}")->assertOk();
        $this->deleteJson("/api/facilities/{$facility->id}/staff/{$registered->id}")->assertOk();

        $this->assertFalse($created->user->fresh()->is_active);
        $this->assertTrue($registered->user->fresh()->is_active, 'a registered account keeps working as a customer');

        $this->postJson('/api/auth/login', ['login' => 'juan', 'password' => 'secret123'])->assertForbidden();
    }

    public function test_a_username_account_can_update_its_profile_without_an_email(): void
    {
        $facility = $this->facilityOwnedBy(User::factory()->facilityOwner()->create());
        $staff = $this->staffAccountAt($facility, 'juan');
        $this->actingAsUser($staff->user);

        $this->putJson('/api/auth/profile', ['name' => 'Juan D.', 'phone' => '0917'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Juan D.')
            ->assertJsonPath('data.email', null)
            ->assertJsonPath('data.username', 'juan');

        $this->actingAsCustomer();
        $this->putJson('/api/auth/profile', ['name' => 'No Email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    /**
     * A staff account created by the facility's owner, the way the API does it.
     */
    private function staffAccountAt(Facility $facility, string $username, string $password = 'password'): FacilityStaff
    {
        $user = User::factory()->create(['email' => null, 'username' => $username, 'password' => $password]);
        $user->forceFill(['created_by' => $facility->owner_id])->save();
        $user->assignRole(UserRole::FacilityStaff);

        return FacilityStaff::factory()->for($facility)->for($user)->create();
    }
}
