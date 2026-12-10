<?php

namespace Tests\Feature\Facility;

use App\Enums\StaffPermission;
use App\Models\CancellationPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CancellationPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Standard',
            'description' => 'Full refund 24h before, half 6h before.',
            'rules' => [
                ['hours_before_booking' => 6, 'refund_percentage' => 50],
                ['hours_before_booking' => 24, 'refund_percentage' => 100],
            ],
            ...$overrides,
        ];
    }

    public function test_first_policy_becomes_the_default_and_rules_are_sorted(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);

        $this->postJson("/api/facilities/{$facility->id}/cancellation-policies", $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.is_default', true)
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.rules.0.hours_before_booking', 24)
            ->assertJsonPath('data.rules.0.refund_percentage', 100)
            ->assertJsonPath('data.rules.1.hours_before_booking', 6);
    }

    public function test_making_a_policy_default_unsets_the_previous_one(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $old = CancellationPolicy::factory()->for($facility)->create(['is_default' => true]);

        $this->postJson("/api/facilities/{$facility->id}/cancellation-policies", $this->payload(['name' => 'Strict', 'is_default' => true]))
            ->assertCreated()
            ->assertJsonPath('data.is_default', true);

        $this->assertFalse($old->fresh()->is_default);
    }

    public function test_default_cannot_be_unset_or_deactivated_directly(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $policy = CancellationPolicy::factory()->for($facility)->create(['is_default' => true]);
        $url = "/api/facilities/{$facility->id}/cancellation-policies/{$policy->id}";

        $this->putJson($url, ['is_default' => false])->assertUnprocessable()->assertJsonValidationErrors('is_default');
        $this->putJson($url, ['is_active' => false])->assertUnprocessable()->assertJsonValidationErrors('is_active');
    }

    public function test_update_replaces_rules_only_when_sent(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $policy = CancellationPolicy::factory()->for($facility)->withRules([24 => 100, 6 => 50])->create();
        $url = "/api/facilities/{$facility->id}/cancellation-policies/{$policy->id}";

        $this->putJson($url, ['name' => 'Renamed'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Renamed')
            ->assertJsonCount(2, 'data.rules');

        $this->putJson($url, ['rules' => [['hours_before_booking' => 48, 'refund_percentage' => 80]]])
            ->assertOk()
            ->assertJsonCount(1, 'data.rules')
            ->assertJsonPath('data.rules.0.hours_before_booking', 48);
    }

    public function test_rules_are_validated(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $url = "/api/facilities/{$facility->id}/cancellation-policies";

        $this->postJson($url, $this->payload(['rules' => []]))->assertJsonValidationErrors('rules');
        $this->postJson($url, $this->payload(['rules' => [['hours_before_booking' => 24, 'refund_percentage' => 120]]]))
            ->assertJsonValidationErrors('rules.0.refund_percentage');
        $this->postJson($url, $this->payload(['rules' => [
            ['hours_before_booking' => 24, 'refund_percentage' => 100],
            ['hours_before_booking' => 24, 'refund_percentage' => 50],
        ]]))->assertJsonValidationErrors('rules.0.hours_before_booking');
    }

    public function test_deleting_the_default_promotes_another_active_policy(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $default = CancellationPolicy::factory()->for($facility)->create(['is_default' => true]);
        $other = CancellationPolicy::factory()->for($facility)->create();
        CancellationPolicy::factory()->for($facility)->create(['is_active' => false]);

        $this->deleteJson("/api/facilities/{$facility->id}/cancellation-policies/{$default->id}")->assertOk();

        $this->assertSoftDeleted($default);
        $this->assertTrue($other->fresh()->is_default);
    }

    public function test_policies_are_public_but_only_pricing_managers_change_them(): void
    {
        $facility = $this->someoneElsesFacility();
        $policy = CancellationPolicy::factory()->for($facility)->withRules([24 => 100])->create(['is_default' => true]);

        $this->actingAsCustomer();
        $this->getJson("/api/facilities/{$facility->id}/cancellation-policies")
            ->assertOk()
            ->assertJsonPath('data.0.rules.0.refund_percentage', 100);
        $this->getJson("/api/facilities/{$facility->id}/cancellation-policies/{$policy->id}")->assertOk();
        $this->postJson("/api/facilities/{$facility->id}/cancellation-policies", $this->payload())->assertForbidden();

        $this->actingAsOwner();
        $this->deleteJson("/api/facilities/{$facility->id}/cancellation-policies/{$policy->id}")->assertForbidden();

        $this->actingAsStaffAt($facility, StaffPermission::ManagePricing);
        $this->postJson("/api/facilities/{$facility->id}/cancellation-policies", $this->payload(['name' => 'Staff made']))->assertCreated();
    }

    public function test_policy_of_another_facility_is_not_found(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $foreign = CancellationPolicy::factory()->create();

        $this->getJson("/api/facilities/{$facility->id}/cancellation-policies/{$foreign->id}")->assertNotFound();
    }
}
