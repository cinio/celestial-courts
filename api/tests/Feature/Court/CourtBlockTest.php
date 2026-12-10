<?php

namespace Tests\Feature\Court;

use App\Enums\StaffPermission;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Support\LocalTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourtBlockTest extends TestCase
{
    use RefreshDatabase;

    private function at(string $modifier): string
    {
        return LocalTime::now()->modify($modifier)->format(LocalTime::FORMAT);
    }

    public function test_owner_can_block_a_court(): void
    {
        $owner = $this->actingAsOwner();
        $court = Court::factory()->for($this->facilityOwnedBy($owner))->create();
        $start = $this->at('+1 day 08:00');
        $end = $this->at('+1 day 12:00');

        $this->postJson("/api/courts/{$court->id}/blocks", [
            'start_at' => $start,
            'end_at' => $end,
            'reason' => 'Resurfacing',
            'notes' => 'Contractor arrives at 7',
        ])
            ->assertCreated()
            ->assertJsonPath('data.court_id', $court->id)
            ->assertJsonPath('data.start_at', $start)
            ->assertJsonPath('data.end_at', $end)
            ->assertJsonPath('data.created_by', $owner->id);
    }

    public function test_block_must_end_after_it_starts_and_in_the_future(): void
    {
        $owner = $this->actingAsOwner();
        $court = Court::factory()->for($this->facilityOwnedBy($owner))->create();

        $this->postJson("/api/courts/{$court->id}/blocks", [
            'start_at' => $this->at('+1 day 12:00'),
            'end_at' => $this->at('+1 day 08:00'),
        ])->assertUnprocessable()->assertJsonValidationErrors('end_at');

        $this->postJson("/api/courts/{$court->id}/blocks", [
            'start_at' => $this->at('-2 days 08:00'),
            'end_at' => $this->at('-2 days 12:00'),
        ])->assertUnprocessable()->assertJsonValidationErrors('end_at');

        $this->postJson("/api/courts/{$court->id}/blocks", [
            'start_at' => '2027-01-05T08:00:00Z',
            'end_at' => '2027-01-05 12:00',
        ])->assertUnprocessable()->assertJsonValidationErrors('start_at');
    }

    public function test_index_filters_to_blocks_overlapping_the_window(): void
    {
        $owner = $this->actingAsOwner();
        $court = Court::factory()->for($this->facilityOwnedBy($owner))->create();
        CourtBlock::factory()->for($court)->create(['start_at' => '2030-01-10 08:00', 'end_at' => '2030-01-10 10:00']);
        $inWindow = CourtBlock::factory()->for($court)->create(['start_at' => '2030-01-11 23:00', 'end_at' => '2030-01-12 01:00']);
        CourtBlock::factory()->for($court)->create(['start_at' => '2030-01-13 08:00', 'end_at' => '2030-01-13 10:00']);

        $this->getJson("/api/courts/{$court->id}/blocks?from=2030-01-12 00:00&to=2030-01-13 00:00")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $inWindow->id);

        $this->getJson("/api/courts/{$court->id}/blocks")->assertJsonCount(3, 'data');
    }

    public function test_owner_can_update_and_delete_a_block(): void
    {
        $owner = $this->actingAsOwner();
        $court = Court::factory()->for($this->facilityOwnedBy($owner))->create();
        $block = CourtBlock::factory()->for($court)->create();

        $this->putJson("/api/courts/{$court->id}/blocks/{$block->id}", [
            'start_at' => $this->at('+3 days 09:00'),
            'end_at' => $this->at('+3 days 11:00'),
            'reason' => 'Private event',
        ])
            ->assertOk()
            ->assertJsonPath('data.reason', 'Private event');

        $this->deleteJson("/api/courts/{$court->id}/blocks/{$block->id}")->assertOk();
        $this->assertSoftDeleted($block);
    }

    public function test_staff_with_schedule_permission_can_manage_blocks(): void
    {
        $court = Court::factory()->for($this->someoneElsesFacility())->create();
        $this->actingAsStaffAt($court->facility, StaffPermission::ManageSchedules);

        $this->postJson("/api/courts/{$court->id}/blocks", [
            'start_at' => $this->at('+1 day 08:00'),
            'end_at' => $this->at('+1 day 09:00'),
        ])->assertCreated();

        $this->getJson("/api/courts/{$court->id}/blocks")->assertOk();
    }

    public function test_customers_staff_without_permission_and_other_owners_cannot_see_or_manage_blocks(): void
    {
        $court = Court::factory()->for($this->someoneElsesFacility())->create();
        $block = CourtBlock::factory()->for($court)->create();
        $payload = ['start_at' => $this->at('+1 day 08:00'), 'end_at' => $this->at('+1 day 09:00')];

        foreach ([
            fn () => $this->actingAsCustomer(),
            fn () => $this->actingAsOwner(),
            fn () => $this->actingAsStaffAt($court->facility, StaffPermission::ManagePricing),
        ] as $signIn) {
            $signIn();

            $this->getJson("/api/courts/{$court->id}/blocks")->assertForbidden();
            $this->getJson("/api/courts/{$court->id}/blocks/{$block->id}")->assertForbidden();
            $this->postJson("/api/courts/{$court->id}/blocks", $payload)->assertForbidden();
            $this->putJson("/api/courts/{$court->id}/blocks/{$block->id}", $payload)->assertForbidden();
            $this->deleteJson("/api/courts/{$court->id}/blocks/{$block->id}")->assertForbidden();
        }
    }

    public function test_block_of_another_court_is_not_found(): void
    {
        $owner = $this->actingAsOwner();
        $court = Court::factory()->for($this->facilityOwnedBy($owner))->create();
        $foreign = CourtBlock::factory()->create();

        $this->getJson("/api/courts/{$court->id}/blocks/{$foreign->id}")->assertNotFound();
        $this->deleteJson("/api/courts/{$court->id}/blocks/{$foreign->id}")->assertNotFound();
    }
}
