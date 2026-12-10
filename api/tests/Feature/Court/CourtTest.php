<?php

namespace Tests\Feature\Court;

use App\Models\Court;
use App\Models\Facility;
use App\Models\Sport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourtTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_add_a_court_to_their_facility(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $sport = Sport::factory()->create();

        $this->postJson("/api/facilities/{$facility->id}/courts", [
            'sport_id' => $sport->id,
            'name' => 'Court A',
            'court_number' => 1,
        ])
            ->assertCreated()
            ->assertJsonPath('data.facility_id', $facility->id)
            ->assertJsonPath('data.name', 'Court A')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.sport.id', $sport->id);
    }

    public function test_court_is_created_in_the_route_facility_not_the_body_one(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $other = $this->someoneElsesFacility();

        $this->postJson("/api/facilities/{$facility->id}/courts", [
            'facility_id' => $other->id,
            'sport_id' => Sport::factory()->create()->id,
            'name' => 'Court A',
        ])->assertCreated();

        $this->assertSame(0, $other->courts()->count());
    }

    public function test_court_name_must_be_unique_per_facility_and_sport(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $existing = Court::factory()->for($facility)->create(['name' => 'Court A']);

        $this->postJson("/api/facilities/{$facility->id}/courts", [
            'sport_id' => $existing->sport_id,
            'name' => 'Court A',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        // Same name under another facility is fine.
        $otherFacility = $this->facilityOwnedBy($owner);
        $this->postJson("/api/facilities/{$otherFacility->id}/courts", [
            'sport_id' => $existing->sport_id,
            'name' => 'Court A',
        ])->assertCreated();
    }

    public function test_owner_cannot_add_courts_to_someone_elses_facility(): void
    {
        $this->actingAsOwner();
        $facility = $this->someoneElsesFacility();

        $this->postJson("/api/facilities/{$facility->id}/courts", [
            'sport_id' => Sport::factory()->create()->id,
            'name' => 'Sneaky Court',
        ])->assertForbidden();

        $this->assertDatabaseMissing('courts', ['name' => 'Sneaky Court']);
    }

    public function test_index_lists_the_facilitys_courts_with_their_own_ids(): void
    {
        $facility = Facility::factory()->create(['name' => 'Facility Name']);
        $courts = Court::factory()->count(2)->for($facility)->create();
        Court::factory()->create();
        $this->actingAsCustomer();

        $response = $this->getJson("/api/facilities/{$facility->id}/courts")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        // Regression: the old join returned the facility's id and name in place of the court's.
        $this->assertEqualsCanonicalizing($courts->pluck('id')->all(), $response->json('data.*.id'));
        $this->assertNotContains('Facility Name', $response->json('data.*.name'));
    }

    public function test_show_returns_the_court_or_404(): void
    {
        $court = Court::factory()->create();
        $this->actingAsCustomer();

        $this->getJson("/api/courts/{$court->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $court->id);

        $this->getJson('/api/courts/999999')->assertNotFound();
    }

    public function test_update_returns_the_updated_court(): void
    {
        $owner = $this->actingAsOwner();
        $court = Court::factory()->for($this->facilityOwnedBy($owner))->create();

        $this->putJson("/api/courts/{$court->id}", [
            'sport_id' => $court->sport_id,
            'name' => 'Renamed Court',
            'court_number' => 7,
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.id', $court->id)
            ->assertJsonPath('data.name', 'Renamed Court')
            ->assertJsonPath('data.court_number', 7)
            ->assertJsonPath('data.is_active', false);
    }

    public function test_update_cannot_move_a_court_to_another_facility(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $court = Court::factory()->for($facility)->create();

        $this->putJson("/api/courts/{$court->id}", [
            'facility_id' => $this->facilityOwnedBy($owner)->id,
            'sport_id' => $court->sport_id,
            'name' => $court->name,
        ])->assertOk();

        $this->assertSame($facility->id, $court->fresh()->facility_id);
    }

    public function test_owner_cannot_update_or_delete_someone_elses_court(): void
    {
        $this->actingAsOwner();
        $court = Court::factory()->for($this->someoneElsesFacility())->create();

        $this->putJson("/api/courts/{$court->id}", [
            'sport_id' => $court->sport_id,
            'name' => 'Hijacked',
        ])->assertForbidden();

        $this->deleteJson("/api/courts/{$court->id}")->assertForbidden();

        $this->assertNotSoftDeleted($court);
    }

    public function test_owner_can_delete_their_court(): void
    {
        $owner = $this->actingAsOwner();
        $court = Court::factory()->for($this->facilityOwnedBy($owner))->create();

        $this->deleteJson("/api/courts/{$court->id}")->assertOk();

        $this->assertSoftDeleted($court);
    }

    public function test_admin_can_manage_any_court(): void
    {
        $this->actingAsAdmin();
        $court = Court::factory()->for($this->someoneElsesFacility())->create();

        $this->putJson("/api/courts/{$court->id}", [
            'sport_id' => $court->sport_id,
            'name' => 'Admin Edit',
        ])->assertOk();

        $this->deleteJson("/api/courts/{$court->id}")->assertOk();
    }
}
