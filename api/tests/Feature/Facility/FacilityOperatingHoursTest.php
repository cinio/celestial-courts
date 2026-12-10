<?php

namespace Tests\Feature\Facility;

use App\Models\Facility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacilityOperatingHoursTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Mon-Sat 08:00-22:00, Sunday closed.
     */
    private function week(): array
    {
        $days = [];

        foreach (range(1, 6) as $day) {
            $days[] = ['day_of_week' => $day, 'open_time' => '08:00', 'close_time' => '22:00'];
        }

        $days[] = ['day_of_week' => 7, 'open_time' => null, 'close_time' => null];

        return $days;
    }

    public function test_owner_can_save_the_week(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);

        $this->postJson("/api/facilities/{$facility->id}/operating-hours", $this->week())
            ->assertOk()
            ->assertJsonPath('message', 'Operating hours saved successfully.')
            ->assertJsonCount(7, 'data')
            ->assertJsonPath('data.0.open_time', '08:00')
            ->assertJsonPath('data.0.is_closed', false)
            ->assertJsonPath('data.6.is_closed', true);
    }

    public function test_saving_again_updates_instead_of_duplicating(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $week = $this->week();

        $this->postJson("/api/facilities/{$facility->id}/operating-hours", $week)->assertOk();

        $week[0]['open_time'] = '06:00';
        $this->postJson("/api/facilities/{$facility->id}/operating-hours", $week)
            ->assertOk()
            ->assertJsonPath('data.0.open_time', '06:00');

        $this->assertDatabaseCount('facility_operating_hours', 7);
    }

    public function test_all_seven_days_are_required(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);

        $this->postJson("/api/facilities/{$facility->id}/operating-hours", array_slice($this->week(), 0, 5))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('day_of_week');
    }

    public function test_closing_time_must_be_after_opening_time(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $week = $this->week();
        $week[0]['close_time'] = '07:00';

        $this->postJson("/api/facilities/{$facility->id}/operating-hours", $week)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('0.close_time');
    }

    public function test_owner_cannot_set_hours_for_someone_elses_facility(): void
    {
        $this->actingAsOwner();
        $facility = $this->someoneElsesFacility();

        $this->postJson("/api/facilities/{$facility->id}/operating-hours", $this->week())->assertForbidden();
    }

    public function test_anyone_signed_in_can_read_hours(): void
    {
        $facility = Facility::factory()->create();
        $this->actingAsCustomer();

        $this->getJson("/api/facilities/{$facility->id}/operating-hours")->assertOk();
    }
}
