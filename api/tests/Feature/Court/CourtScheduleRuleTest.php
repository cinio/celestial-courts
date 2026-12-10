<?php

namespace Tests\Feature\Court;

use App\Models\Court;
use App\Models\CourtScheduleRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourtScheduleRuleTest extends TestCase
{
    use RefreshDatabase;

    private function schedules(): array
    {
        return [
            'schedules' => [
                ['day_of_week' => 1, 'start_time' => '08:00', 'end_time' => '20:00'],
                ['day_of_week' => 2, 'start_time' => '09:00', 'end_time' => '21:00', 'effective_from' => '2027-01-01', 'effective_until' => '2027-06-30'],
            ],
        ];
    }

    public function test_owner_can_save_schedule_rules(): void
    {
        $owner = $this->actingAsOwner();
        $court = Court::factory()->for($this->facilityOwnedBy($owner))->create();

        $this->postJson("/api/courts/{$court->id}/schedule-rules", $this->schedules())
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.court_id', $court->id)
            ->assertJsonPath('data.0.start_time', '08:00')
            ->assertJsonPath('data.1.effective_from', '2027-01-01')
            ->assertJsonPath('data.1.effective_until', '2027-06-30');
    }

    public function test_saving_a_day_again_replaces_its_rule(): void
    {
        $owner = $this->actingAsOwner();
        $court = Court::factory()->for($this->facilityOwnedBy($owner))->create();

        $this->postJson("/api/courts/{$court->id}/schedule-rules", $this->schedules())->assertOk();
        $this->postJson("/api/courts/{$court->id}/schedule-rules", [
            'schedules' => [['day_of_week' => 1, 'start_time' => '10:00', 'end_time' => '18:00']],
        ])->assertOk();

        $this->assertDatabaseCount('court_schedule_rules', 2);
        $this->assertDatabaseHas('court_schedule_rules', ['court_id' => $court->id, 'day_of_week' => 1, 'start_time' => '10:00']);
    }

    public function test_end_time_must_be_after_start_time(): void
    {
        $owner = $this->actingAsOwner();
        $court = Court::factory()->for($this->facilityOwnedBy($owner))->create();

        $this->postJson("/api/courts/{$court->id}/schedule-rules", [
            'schedules' => [['day_of_week' => 1, 'start_time' => '20:00', 'end_time' => '08:00']],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('schedules.0.end_time');
    }

    public function test_owner_cannot_set_rules_on_someone_elses_court(): void
    {
        $this->actingAsOwner();
        $court = Court::factory()->for($this->someoneElsesFacility())->create();

        $this->postJson("/api/courts/{$court->id}/schedule-rules", $this->schedules())->assertForbidden();
    }

    public function test_anyone_signed_in_can_read_rules(): void
    {
        $court = Court::factory()->create();
        $this->actingAsCustomer();

        $this->getJson("/api/courts/{$court->id}/schedule-rules")
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_owner_can_view_update_and_delete_one_rule(): void
    {
        $owner = $this->actingAsOwner();
        $court = Court::factory()->for($this->facilityOwnedBy($owner))->create();
        $this->postJson("/api/courts/{$court->id}/schedule-rules", $this->schedules())->assertOk();
        $rule = CourtScheduleRule::where('court_id', $court->id)->where('day_of_week', 1)->first();
        $url = "/api/courts/{$court->id}/schedule-rules/{$rule->id}";

        $this->getJson($url)->assertOk()->assertJsonPath('data.id', $rule->id);

        $this->putJson($url, ['day_of_week' => 3, 'start_time' => '07:00', 'end_time' => '19:00', 'is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.day_of_week', 3)
            ->assertJsonPath('data.start_time', '07:00')
            ->assertJsonPath('data.is_active', false);

        $this->deleteJson($url)->assertOk();
        $this->assertSoftDeleted($rule);
    }

    public function test_a_rule_cannot_move_onto_a_day_that_already_has_one(): void
    {
        $owner = $this->actingAsOwner();
        $court = Court::factory()->for($this->facilityOwnedBy($owner))->create();
        $this->postJson("/api/courts/{$court->id}/schedule-rules", $this->schedules())->assertOk();
        $monday = CourtScheduleRule::where('court_id', $court->id)->where('day_of_week', 1)->first();

        $this->putJson("/api/courts/{$court->id}/schedule-rules/{$monday->id}", ['day_of_week' => 2, 'start_time' => '08:00', 'end_time' => '20:00'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('day_of_week');

        // Keeping its own day is fine.
        $this->putJson("/api/courts/{$court->id}/schedule-rules/{$monday->id}", ['day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '20:00'])
            ->assertOk();
    }

    public function test_other_owners_cannot_update_or_delete_a_rule(): void
    {
        $court = Court::factory()->for($this->someoneElsesFacility())->create();
        $rule = CourtScheduleRule::create(['court_id' => $court->id, 'day_of_week' => 1, 'start_time' => '08:00', 'end_time' => '20:00']);
        $this->actingAsOwner();

        $this->putJson("/api/courts/{$court->id}/schedule-rules/{$rule->id}", ['day_of_week' => 1, 'start_time' => '08:00', 'end_time' => '21:00'])->assertForbidden();
        $this->deleteJson("/api/courts/{$court->id}/schedule-rules/{$rule->id}")->assertForbidden();
    }

    public function test_a_rule_of_another_court_is_not_found(): void
    {
        $owner = $this->actingAsOwner();
        $court = Court::factory()->for($this->facilityOwnedBy($owner))->create();
        $foreign = CourtScheduleRule::create(['court_id' => Court::factory()->create()->id, 'day_of_week' => 1, 'start_time' => '08:00', 'end_time' => '20:00']);

        $this->getJson("/api/courts/{$court->id}/schedule-rules/{$foreign->id}")->assertNotFound();
    }
}
