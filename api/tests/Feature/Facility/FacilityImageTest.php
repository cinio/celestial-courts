<?php

namespace Tests\Feature\Facility;

use App\Models\Facility;
use App\Models\FacilityImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FacilityImageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A real 1x1 PNG, so the tests don't need the GD extension.
     */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private function fakeImage(string $name = 'court.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG));
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function upload(Facility $facility)
    {
        return $this->post("/api/facilities/{$facility->id}/images", [
            'image' => $this->fakeImage(),
            'alt_text' => 'Main hall',
        ], ['Accept' => 'application/json']);
    }

    public function test_owner_can_upload_images_and_the_first_is_primary(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);

        $first = $this->upload($facility)
            ->assertCreated()
            ->assertJsonPath('data.facility_id', $facility->id)
            ->assertJsonPath('data.sort_order', 1)
            ->assertJsonPath('data.is_primary', true)
            ->assertJsonPath('data.alt_text', 'Main hall');

        $this->upload($facility)
            ->assertCreated()
            ->assertJsonPath('data.sort_order', 2)
            ->assertJsonPath('data.is_primary', false);

        Storage::disk('public')->assertExists(FacilityImage::find($first->json('data.id'))->image_url);
    }

    public function test_upload_uses_the_facility_from_the_route(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $other = $this->someoneElsesFacility();

        $this->post("/api/facilities/{$facility->id}/images", [
            'image' => $this->fakeImage(),
            'id' => $other->id,
            'facility_id' => $other->id,
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertSame(0, $other->images()->count());
        $this->assertSame(1, $facility->images()->count());
    }

    public function test_svg_uploads_are_rejected(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);

        $this->post("/api/facilities/{$facility->id}/images", [
            'image' => UploadedFile::fake()->create('x.svg', 1, 'image/svg+xml'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');
    }

    public function test_owner_cannot_manage_images_of_someone_elses_facility(): void
    {
        $this->actingAsOwner();
        $facility = $this->someoneElsesFacility();
        $image = FacilityImage::factory()->for($facility)->create();

        $this->upload($facility)->assertForbidden();
        $this->putJson("/api/facilities/{$facility->id}/images/{$image->id}", ['is_primary' => true])->assertForbidden();
        $this->postJson("/api/facilities/{$facility->id}/images/{$image->id}/sort", ['sort_order' => 1])->assertForbidden();
        $this->deleteJson("/api/facilities/{$facility->id}/images/{$image->id}")->assertForbidden();
    }

    public function test_index_only_lists_the_facilitys_images_in_order(): void
    {
        $facility = Facility::factory()->create();
        FacilityImage::factory()->for($facility)->create(['sort_order' => 2]);
        FacilityImage::factory()->for($facility)->create(['sort_order' => 1]);
        FacilityImage::factory()->create();
        $this->actingAsCustomer();

        $this->getJson("/api/facilities/{$facility->id}/images")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.sort_order', 1)
            ->assertJsonPath('data.1.sort_order', 2);
    }

    public function test_image_of_another_facility_is_not_found(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $foreignImage = FacilityImage::factory()->create();

        $this->getJson("/api/facilities/{$facility->id}/images/{$foreignImage->id}")->assertNotFound();
        $this->putJson("/api/facilities/{$facility->id}/images/{$foreignImage->id}", ['is_primary' => true])->assertNotFound();
        $this->deleteJson("/api/facilities/{$facility->id}/images/{$foreignImage->id}")->assertNotFound();

        $this->assertModelExists($foreignImage);
    }

    public function test_setting_primary_unsets_the_previous_primary(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $old = FacilityImage::factory()->for($facility)->create(['sort_order' => 1, 'is_primary' => true]);
        $new = FacilityImage::factory()->for($facility)->create(['sort_order' => 2]);

        $this->putJson("/api/facilities/{$facility->id}/images/{$new->id}", ['is_primary' => true])
            ->assertOk()
            ->assertJsonPath('data.is_primary', true);

        $this->assertFalse($old->fresh()->is_primary);
    }

    public function test_delete_removes_the_file_and_closes_the_sort_gap(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);

        $ids = collect(range(1, 3))->map(fn () => $this->upload($facility)->json('data.id'));
        $first = FacilityImage::find($ids[0]);

        $this->deleteJson("/api/facilities/{$facility->id}/images/{$first->id}")->assertOk();

        Storage::disk('public')->assertMissing($first->image_url);
        $this->assertDatabaseMissing('facility_images', ['id' => $first->id]);
        $this->assertSame([1, 2], $facility->images()->pluck('sort_order')->all());
        $this->assertTrue(FacilityImage::find($ids[1])->is_primary, 'next image becomes primary');
    }

    public function test_owner_can_move_an_image(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        [$a, $b, $c] = collect(range(1, 3))
            ->map(fn ($n) => FacilityImage::factory()->for($facility)->create(['sort_order' => $n]))
            ->all();

        $this->postJson("/api/facilities/{$facility->id}/images/{$c->id}/sort", ['sort_order' => 1])
            ->assertOk()
            ->assertJsonPath('data.0.id', $c->id)
            ->assertJsonPath('data.1.id', $a->id)
            ->assertJsonPath('data.2.id', $b->id);

        // Positions past the end are clamped to the last slot.
        $this->postJson("/api/facilities/{$facility->id}/images/{$c->id}/sort", ['sort_order' => 99])
            ->assertOk()
            ->assertJsonPath('data.2.id', $c->id);
    }
}
