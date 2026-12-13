<?php

namespace Tests\Feature\Facility;

use App\Enums\StaffPermission;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\CourtBlock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsBookableCourts;
use Tests\TestCase;

class FacilityBlockTest extends TestCase
{
    use BuildsBookableCourts;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeLocalTime();
    }

    private function payload(array $courtIds, array $overrides = []): array
    {
        return [
            'court_ids' => $courtIds,
            'date' => self::NEXT_MONDAY,
            'start_time' => '17:00',
            'end_time' => '20:00',
            'reason' => 'League night',
            ...$overrides,
        ];
    }

    public function test_owner_blocks_two_courts_every_week(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->bookableFacility($owner);
        $a = $this->bookableCourt($facility);
        $b = $this->bookableCourt($facility);

        $this->postJson("/api/facilities/{$facility->id}/blocks", $this->payload([$a->id, $b->id], ['repeat_weeks' => 4]))
            ->assertCreated()
            ->assertJsonCount(8, 'data.blocks')
            ->assertJsonPath('data.skipped', []);

        $this->assertSame(1, CourtBlock::distinct()->count('series_id'));
        $this->assertDatabaseHas('court_blocks', ['court_id' => $a->id, 'start_at' => '2030-07-01 17:00:00']);

        $this->getJson("/api/facilities/{$facility->id}/blocks?date=2030-06-17")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.series_size', 8);

        $this->assertDatabaseHas('activity_logs', ['facility_id' => $facility->id, 'user_id' => $owner->id, 'action' => 'block.created']);
    }

    public function test_a_booked_time_is_a_conflict_unless_skipped(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->bookableFacility($owner);
        $court = $this->bookableCourt($facility);
        Booking::factory()->for($court)->at('2030-06-17 18:00')->withSlots()->create([
            'user_id' => User::factory()->customer()->create()->id,
        ]);

        $this->postJson("/api/facilities/{$facility->id}/blocks", $this->payload([$court->id], ['repeat_weeks' => 3]))
            ->assertUnprocessable()
            ->assertJsonCount(1, 'errors.conflicts');

        $this->assertSame(0, CourtBlock::count());

        $this->postJson("/api/facilities/{$facility->id}/blocks", $this->payload([$court->id], ['repeat_weeks' => 3, 'skip_conflicts' => true]))
            ->assertCreated()
            ->assertJsonCount(2, 'data.blocks')
            ->assertJsonCount(1, 'data.skipped');
    }

    public function test_blocked_time_cannot_be_booked(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->bookableFacility($owner);
        $court = $this->bookableCourt($facility);
        $this->postJson("/api/facilities/{$facility->id}/blocks", $this->payload([$court->id]))->assertCreated();

        $this->actingAsCustomer();
        $this->postJson('/api/bookings', $this->holdPayload($court, '18:00', '19:00'))->assertJsonValidationErrors('start_at');
    }

    public function test_removing_one_following_or_the_whole_series(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->bookableFacility($owner);
        $court = $this->bookableCourt($facility);
        $this->postJson("/api/facilities/{$facility->id}/blocks", $this->payload([$court->id], ['repeat_weeks' => 5]))->assertCreated();
        $blocks = CourtBlock::orderBy('start_at')->get();

        $this->deleteJson("/api/facilities/{$facility->id}/blocks/{$blocks[0]->id}")
            ->assertOk()->assertJsonPath('data.removed', 1);
        $this->deleteJson("/api/facilities/{$facility->id}/blocks/{$blocks[3]->id}?scope=following")
            ->assertOk()->assertJsonPath('data.removed', 2);
        $this->deleteJson("/api/facilities/{$facility->id}/blocks/{$blocks[1]->id}?scope=series")
            ->assertOk()->assertJsonPath('data.removed', 2);

        $this->assertSame(0, CourtBlock::count());
        $this->assertSame(3, ActivityLog::where('action', 'block.deleted')->count());
    }

    public function test_staff_need_manage_schedules_to_block(): void
    {
        $facility = $this->bookableFacility();
        $court = $this->bookableCourt($facility);

        $this->actingAsStaffAt($facility, StaffPermission::CheckIn);
        $this->postJson("/api/facilities/{$facility->id}/blocks", $this->payload([$court->id]))->assertForbidden();
        $this->getJson("/api/facilities/{$facility->id}/blocks?date=" . self::NEXT_MONDAY)->assertOk();

        $this->actingAsStaffAt($facility, StaffPermission::ManageSchedules);
        $this->postJson("/api/facilities/{$facility->id}/blocks", $this->payload([$court->id]))->assertCreated();
    }

    public function test_others_cannot_see_or_block_a_facility(): void
    {
        $facility = $this->bookableFacility();
        $court = $this->bookableCourt($facility);

        $this->actingAsOwner();
        $this->postJson("/api/facilities/{$facility->id}/blocks", $this->payload([$court->id]))->assertForbidden();
        $this->getJson("/api/facilities/{$facility->id}/blocks?date=" . self::NEXT_MONDAY)->assertForbidden();
    }

    public function test_courts_must_belong_to_the_facility_and_end_in_the_future(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->bookableFacility($owner);
        $court = $this->bookableCourt($facility);
        $other = $this->bookableCourt();

        $this->postJson("/api/facilities/{$facility->id}/blocks", $this->payload([$other->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('court_ids');
        $this->postJson("/api/facilities/{$facility->id}/blocks", $this->payload([$court->id], ['date' => '2030-06-01']))
            ->assertUnprocessable()->assertJsonValidationErrors('date');
    }
}
