<?php

namespace Tests\Feature\Facility;

use App\Models\Court;
use App\Models\Facility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacilityTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Sunrise Badminton Hub',
            'description' => 'Six indoor courts',
            'address' => '123 Rizal Ave',
            'city' => 'Makati',
            'province' => 'Metro Manila',
            'postal_code' => '1200',
            'latitude' => 14.5547,
            'longitude' => 121.0244,
            'phone' => '0281234567',
            'email' => 'hello@sunrise.test',
            ...$overrides,
        ];
    }

    public function test_facility_owner_can_create_a_facility(): void
    {
        $owner = $this->actingAsOwner();

        $this->postJson('/api/facilities', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.name', 'Sunrise Badminton Hub')
            ->assertJsonPath('data.slug', 'sunrise-badminton-hub')
            ->assertJsonPath('data.owner_id', $owner->id)
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.latitude', 14.5547);
    }

    public function test_duplicate_names_get_unique_slugs_even_after_soft_delete(): void
    {
        $this->actingAsOwner();
        Facility::factory()->create(['slug' => 'sunrise-badminton-hub'])->delete();

        $this->postJson('/api/facilities', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.slug', 'sunrise-badminton-hub-2');

        $this->postJson('/api/facilities', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.slug', 'sunrise-badminton-hub-3');
    }

    public function test_customers_cannot_create_facilities(): void
    {
        $this->actingAsCustomer();

        $this->postJson('/api/facilities', $this->payload())->assertForbidden();

        $this->assertDatabaseCount('facilities', 0);
    }

    public function test_create_validates_input(): void
    {
        $this->actingAsOwner();

        $this->postJson('/api/facilities', ['latitude' => 200])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'address', 'city', 'latitude']);
    }

    public function test_anyone_signed_in_can_list_facilities(): void
    {
        Facility::factory()->count(3)->create();
        $this->actingAsCustomer();

        $this->getJson('/api/facilities')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_mine_filter_lists_only_the_owners_facilities(): void
    {
        $owner = $this->actingAsOwner();
        $mine = $this->facilityOwnedBy($owner);
        $this->someoneElsesFacility();

        $this->getJson('/api/facilities?mine=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id);
    }

    public function test_show_includes_courts_images_and_hours(): void
    {
        $facility = Facility::factory()->create();
        Court::factory()->for($facility)->create();
        $this->actingAsCustomer();

        $this->getJson("/api/facilities/{$facility->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $facility->id)
            ->assertJsonCount(1, 'data.courts')
            ->assertJsonStructure(['data' => ['images', 'operating_hours', 'amenities', 'courts' => [['sport']]]]);
    }

    public function test_owner_can_update_their_facility(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);

        $this->putJson("/api/facilities/{$facility->id}", $this->payload(['name' => 'Renamed Hub']))
            ->assertOk()
            ->assertJsonPath('data.name', 'Renamed Hub')
            ->assertJsonPath('data.slug', 'renamed-hub');
    }

    public function test_owner_cannot_update_or_delete_someone_elses_facility(): void
    {
        $this->actingAsOwner();
        $facility = $this->someoneElsesFacility();

        $this->putJson("/api/facilities/{$facility->id}", $this->payload())->assertForbidden();
        $this->deleteJson("/api/facilities/{$facility->id}")->assertForbidden();

        $this->assertNotSoftDeleted($facility);
    }

    public function test_non_owner_gets_403_even_with_an_invalid_payload(): void
    {
        $this->actingAsOwner();
        $facility = $this->someoneElsesFacility();

        $this->putJson("/api/facilities/{$facility->id}", [])->assertForbidden();
    }

    public function test_admin_can_update_and_delete_any_facility(): void
    {
        $this->actingAsAdmin();
        $facility = $this->someoneElsesFacility();

        $this->putJson("/api/facilities/{$facility->id}", $this->payload(['name' => 'Admin Edit']))
            ->assertOk()
            ->assertJsonPath('data.name', 'Admin Edit');

        $this->deleteJson("/api/facilities/{$facility->id}")->assertOk();

        $this->assertSoftDeleted($facility);
    }

    public function test_owner_can_delete_their_facility(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);

        $this->deleteJson("/api/facilities/{$facility->id}")->assertOk();

        $this->assertSoftDeleted($facility);
    }
}
