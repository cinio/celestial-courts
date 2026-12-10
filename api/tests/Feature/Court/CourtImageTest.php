<?php

namespace Tests\Feature\Court;

use App\Enums\StaffPermission;
use App\Models\Court;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourtImageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A real 1x1 PNG, so the tests don't need the GD extension.
     */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function upload(Court $court, ?UploadedFile $file = null)
    {
        return $this->post("/api/courts/{$court->id}/image", [
            'image' => $file ?? UploadedFile::fake()->createWithContent('court.png', base64_decode(self::PNG)),
        ], ['Accept' => 'application/json']);
    }

    public function test_owner_can_set_replace_and_remove_a_court_photo(): void
    {
        $owner = $this->actingAsOwner();
        $court = Court::factory()->for($this->facilityOwnedBy($owner))->create();

        $this->upload($court)->assertOk()->assertJsonPath('data.id', $court->id);
        $first = $court->refresh()->image_path;
        Storage::disk('public')->assertExists($first);
        $this->assertStringStartsWith("courts/{$court->id}/", $first);

        // Replacing deletes the old file.
        $this->upload($court)->assertOk()->assertJsonPath('data.image_url', Storage::disk('public')->url($court->refresh()->image_path));
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($court->image_path);

        $second = $court->image_path;
        $this->deleteJson("/api/courts/{$court->id}/image")->assertOk()->assertJsonPath('data.image_url', null);
        Storage::disk('public')->assertMissing($second);
        $this->assertNull($court->refresh()->image_path);

        // Removing again is fine.
        $this->deleteJson("/api/courts/{$court->id}/image")->assertOk();
    }

    public function test_court_responses_include_the_photo(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $court = Court::factory()->for($facility)->create();
        $this->upload($court)->assertOk();
        $url = Storage::disk('public')->url($court->refresh()->image_path);

        $this->getJson("/api/courts/{$court->id}")->assertJsonPath('data.image_url', $url);
        $this->getJson("/api/facilities/{$facility->id}/courts")->assertJsonPath('data.0.image_url', $url);
        $this->getJson("/api/facilities/{$facility->id}")->assertJsonPath('data.courts.0.image_url', $url);
    }

    public function test_staff_need_manage_courts(): void
    {
        $court = Court::factory()->for($this->someoneElsesFacility())->create();

        $this->actingAsStaffAt($court->facility, StaffPermission::CheckIn);
        $this->upload($court)->assertForbidden();
        $this->deleteJson("/api/courts/{$court->id}/image")->assertForbidden();

        $this->actingAsStaffAt($court->facility, StaffPermission::ManageCourts);
        $this->upload($court)->assertOk();
    }

    public function test_customers_and_other_owners_cannot_change_the_photo(): void
    {
        $court = Court::factory()->for($this->someoneElsesFacility())->create();

        $this->actingAsCustomer();
        $this->upload($court)->assertForbidden();

        $this->actingAsOwner();
        $this->upload($court)->assertForbidden();
        $this->deleteJson("/api/courts/{$court->id}/image")->assertForbidden();
        $this->assertNull($court->refresh()->image_path);
    }

    public function test_only_images_are_accepted(): void
    {
        $owner = $this->actingAsOwner();
        $court = Court::factory()->for($this->facilityOwnedBy($owner))->create();

        $this->upload($court, UploadedFile::fake()->createWithContent('court.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');
        $this->upload($court, UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');
        $this->post("/api/courts/{$court->id}/image", [], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');
    }
}
