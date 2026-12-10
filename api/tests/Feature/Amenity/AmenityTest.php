<?php

namespace Tests\Feature\Amenity;

use App\Models\Amenity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AmenityTest extends TestCase
{
    use RefreshDatabase;

    public function test_anyone_signed_in_can_list_amenities(): void
    {
        Amenity::factory()->create(['name' => 'Parking']);
        $this->actingAsCustomer();

        $this->getJson('/api/amenities')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Parking');
    }

    public function test_admin_can_create_update_and_delete_amenities(): void
    {
        $this->actingAsAdmin();

        $id = $this->postJson('/api/amenities', ['name' => 'Water Station', 'icon' => 'water'])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'water-station')
            ->assertJsonPath('data.is_active', true)
            ->json('data.id');

        $this->putJson("/api/amenities/{$id}", ['name' => 'Free Water'])
            ->assertOk()
            ->assertJsonPath('data.slug', 'free-water');

        $this->deleteJson("/api/amenities/{$id}")->assertOk();
        $this->assertSoftDeleted('amenities', ['id' => $id]);
    }

    public function test_amenity_names_must_be_unique(): void
    {
        $this->actingAsAdmin();
        Amenity::factory()->create(['name' => 'Showers']);

        $this->postJson('/api/amenities', ['name' => 'Showers'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_non_admins_cannot_change_the_catalogue(): void
    {
        $amenity = Amenity::factory()->create();
        $this->actingAsOwner();

        $this->postJson('/api/amenities', ['name' => 'Sauna'])->assertForbidden();
        $this->putJson("/api/amenities/{$amenity->id}", ['name' => 'Sauna'])->assertForbidden();
        $this->deleteJson("/api/amenities/{$amenity->id}")->assertForbidden();
    }

    public function test_owner_can_set_their_facilitys_amenities(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        [$parking, $wifi, $showers] = Amenity::factory()->count(3)->create();
        $facility->amenities()->attach($showers);

        $this->putJson("/api/facilities/{$facility->id}/amenities", ['amenity_ids' => [$parking->id, $wifi->id]])
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->assertEqualsCanonicalizing([$parking->id, $wifi->id], $facility->amenities()->pluck('amenities.id')->all());

        // An empty list clears them.
        $this->putJson("/api/facilities/{$facility->id}/amenities", ['amenity_ids' => []])->assertOk();
        $this->assertSame(0, $facility->amenities()->count());
    }

    public function test_inactive_or_deleted_amenities_cannot_be_chosen(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $inactive = Amenity::factory()->create(['is_active' => false]);
        $deleted = tap(Amenity::factory()->create())->delete();

        $this->putJson("/api/facilities/{$facility->id}/amenities", ['amenity_ids' => [$inactive->id, $deleted->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amenity_ids.0', 'amenity_ids.1']);
    }

    public function test_staff_and_other_owners_cannot_set_amenities(): void
    {
        $facility = $this->someoneElsesFacility();
        $amenity = Amenity::factory()->create();

        $this->actingAsOwner();
        $this->putJson("/api/facilities/{$facility->id}/amenities", ['amenity_ids' => [$amenity->id]])->assertForbidden();

        $this->actingAsStaffAt($facility, ...\App\Enums\StaffPermission::cases());
        $this->putJson("/api/facilities/{$facility->id}/amenities", ['amenity_ids' => [$amenity->id]])->assertForbidden();
    }

    public function test_anyone_signed_in_can_read_a_facilitys_amenities(): void
    {
        $facility = $this->someoneElsesFacility();
        $facility->amenities()->attach(Amenity::factory()->create());
        $this->actingAsCustomer();

        $this->getJson("/api/facilities/{$facility->id}/amenities")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
