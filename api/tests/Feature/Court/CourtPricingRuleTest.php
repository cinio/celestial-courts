<?php

namespace Tests\Feature\Court;

use App\Enums\StaffPermission;
use App\Models\Court;
use App\Models\CourtPricingRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourtPricingRuleTest extends TestCase
{
    use RefreshDatabase;

    private function ownCourt(): Court
    {
        $owner = $this->actingAsOwner();

        return Court::factory()->for($this->facilityOwnedBy($owner))->create();
    }

    public function test_owner_can_add_a_base_price(): void
    {
        $court = $this->ownCourt();

        $this->postJson("/api/courts/{$court->id}/pricing-rules", ['name' => 'Base price', 'price' => 300])
            ->assertCreated()
            ->assertJsonPath('data.price', '300.00')
            ->assertJsonPath('data.currency', 'PHP')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.day_of_week', null)
            ->assertJsonPath('data.start_time', null);
    }

    public function test_rules_of_different_kinds_may_overlap(): void
    {
        $court = $this->ownCourt();

        $rules = [
            ['name' => 'Base price', 'price' => 300],
            ['name' => 'Evening peak', 'start_time' => '18:00', 'end_time' => '22:00', 'price' => 450],
            ['name' => 'Saturday', 'day_of_week' => 6, 'price' => 400],
            ['name' => 'Saturday evening', 'day_of_week' => 6, 'start_time' => '18:00', 'end_time' => '22:00', 'price' => 500],
        ];

        foreach ($rules as $rule) {
            $this->postJson("/api/courts/{$court->id}/pricing-rules", $rule)->assertCreated();
        }

        $this->getJson("/api/courts/{$court->id}/pricing-rules")
            ->assertOk()
            ->assertJsonCount(4, 'data');
    }

    public function test_same_kind_rules_cannot_overlap(): void
    {
        $court = $this->ownCourt();
        $url = "/api/courts/{$court->id}/pricing-rules";

        $this->postJson($url, ['name' => 'Base price', 'price' => 300])->assertCreated();
        $this->postJson($url, ['name' => 'Second base', 'price' => 320])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('start_time');

        $this->postJson($url, ['name' => 'Mon peak', 'day_of_week' => 1, 'start_time' => '18:00', 'end_time' => '22:00', 'price' => 450])->assertCreated();
        $this->postJson($url, ['name' => 'Mon late', 'day_of_week' => 1, 'start_time' => '21:00', 'end_time' => '23:00', 'price' => 500])
            ->assertUnprocessable();

        // Touching ranges, another day, and a different season are fine.
        $this->postJson($url, ['name' => 'Mon late', 'day_of_week' => 1, 'start_time' => '22:00', 'end_time' => '23:00', 'price' => 500])->assertCreated();
        $this->postJson($url, ['name' => 'Tue peak', 'day_of_week' => 2, 'start_time' => '18:00', 'end_time' => '22:00', 'price' => 450])->assertCreated();
        $this->postJson($url, ['name' => 'Holiday base', 'price' => 500, 'effective_from' => '2030-12-24', 'effective_until' => '2030-12-26'])
            ->assertUnprocessable(); // open-ended base price already covers those dates
    }

    public function test_seasonal_rules_overlap_only_when_their_dates_do(): void
    {
        $court = $this->ownCourt();
        $url = "/api/courts/{$court->id}/pricing-rules";

        $this->postJson($url, ['name' => 'Summer', 'price' => 350, 'effective_from' => '2030-03-01', 'effective_until' => '2030-05-31'])->assertCreated();
        $this->postJson($url, ['name' => 'Rainy season', 'price' => 250, 'effective_from' => '2030-06-01', 'effective_until' => '2030-10-31'])->assertCreated();
        $this->postJson($url, ['name' => 'Overlap', 'price' => 300, 'effective_from' => '2030-05-15', 'effective_until' => '2030-06-15'])->assertUnprocessable();
    }

    public function test_inactive_rules_do_not_count_as_overlaps(): void
    {
        $court = $this->ownCourt();
        CourtPricingRule::factory()->for($court)->create(['is_active' => false]);

        $this->postJson("/api/courts/{$court->id}/pricing-rules", ['name' => 'New base', 'price' => 300])->assertCreated();
    }

    public function test_validation(): void
    {
        $court = $this->ownCourt();
        $url = "/api/courts/{$court->id}/pricing-rules";

        $this->postJson($url, ['name' => 'Bad', 'price' => -1])->assertJsonValidationErrors('price');
        $this->postJson($url, ['name' => 'Bad', 'price' => 10.555])->assertJsonValidationErrors('price');
        $this->postJson($url, ['name' => 'Bad', 'price' => 10, 'start_time' => '18:00'])->assertJsonValidationErrors('end_time');
        $this->postJson($url, ['name' => 'Bad', 'price' => 10, 'start_time' => '18:00', 'end_time' => '17:00'])->assertJsonValidationErrors('end_time');
        $this->postJson($url, ['name' => 'Bad', 'price' => 10, 'day_of_week' => 8])->assertJsonValidationErrors('day_of_week');
    }

    public function test_update_checks_overlap_but_ignores_the_rule_itself(): void
    {
        $court = $this->ownCourt();
        $base = CourtPricingRule::factory()->for($court)->create();
        $saturday = CourtPricingRule::factory()->for($court)->create(['name' => 'Saturday', 'day_of_week' => 6, 'price' => '400.00']);

        $this->putJson("/api/courts/{$court->id}/pricing-rules/{$base->id}", ['name' => 'Base price', 'price' => 320])
            ->assertOk()
            ->assertJsonPath('data.price', '320.00');

        // Fields not sent keep their values: still a Saturday price, no clash.
        $this->putJson("/api/courts/{$court->id}/pricing-rules/{$saturday->id}", ['name' => 'Saturday rate', 'price' => 420])
            ->assertOk()
            ->assertJsonPath('data.day_of_week', 6);

        // Made every day, it clashes with the base price.
        $this->putJson("/api/courts/{$court->id}/pricing-rules/{$saturday->id}", ['day_of_week' => null])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('start_time');
    }

    public function test_partial_updates_change_only_what_is_sent(): void
    {
        $court = $this->ownCourt();
        CourtPricingRule::factory()->for($court)->create(['name' => 'Base price']);
        $evening = CourtPricingRule::factory()->for($court)->create(['name' => 'Evening', 'start_time' => '18:00', 'end_time' => '22:00', 'price' => '450.00']);
        $url = "/api/courts/{$court->id}/pricing-rules/{$evening->id}";

        $this->putJson($url, ['price' => 500])->assertOk()->assertJsonPath('data.price', '500.00')->assertJsonPath('data.start_time', '18:00');
        $this->putJson($url, ['is_active' => false])->assertOk()->assertJsonPath('data.is_active', false)->assertJsonPath('data.name', 'Evening');
        $this->putJson($url, ['start_time' => '17:00', 'end_time' => '21:00'])->assertOk()->assertJsonPath('data.start_time', '17:00');
        $this->putJson($url, ['name' => ''])->assertJsonValidationErrors('name');
    }

    public function test_owner_can_delete_a_rule(): void
    {
        $court = $this->ownCourt();
        $rule = CourtPricingRule::factory()->for($court)->create();

        $this->deleteJson("/api/courts/{$court->id}/pricing-rules/{$rule->id}")->assertOk();
        $this->assertSoftDeleted($rule);
    }

    public function test_prices_are_public_but_only_pricing_managers_change_them(): void
    {
        $court = Court::factory()->for($this->someoneElsesFacility())->create();
        $rule = CourtPricingRule::factory()->for($court)->create();

        $this->actingAsCustomer();
        $this->getJson("/api/courts/{$court->id}/pricing-rules")->assertOk()->assertJsonCount(1, 'data');
        $this->postJson("/api/courts/{$court->id}/pricing-rules", ['name' => 'X', 'price' => 1, 'day_of_week' => 1])->assertForbidden();

        $this->actingAsStaffAt($court->facility, StaffPermission::ManageSchedules);
        $this->deleteJson("/api/courts/{$court->id}/pricing-rules/{$rule->id}")->assertForbidden();

        $this->actingAsStaffAt($court->facility, StaffPermission::ManagePricing);
        $this->postJson("/api/courts/{$court->id}/pricing-rules", ['name' => 'Sunday', 'price' => 380, 'day_of_week' => 7])->assertCreated();
    }
}
