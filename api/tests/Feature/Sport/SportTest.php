<?php

namespace Tests\Feature\Sport;

use App\Models\Sport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SportTest extends TestCase
{
    use RefreshDatabase;

    public function test_any_signed_in_user_can_list_and_view_sports(): void
    {
        $sport = Sport::factory()->create(['name' => 'Badminton']);
        $this->actingAsCustomer();

        $this->getJson('/api/sports')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Badminton');

        $this->getJson("/api/sports/{$sport->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $sport->id);
    }

    public function test_admin_can_create_a_sport_with_a_unique_slug(): void
    {
        $this->actingAsAdmin();
        Sport::factory()->create(['name' => 'Old Tennis', 'slug' => 'tennis']);

        $this->postJson('/api/sports', ['name' => 'Tennis', 'description' => 'Outdoor'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Tennis')
            ->assertJsonPath('data.slug', 'tennis-2')
            ->assertJsonPath('data.is_active', true);
    }

    public function test_non_admins_cannot_create_update_or_delete_sports(): void
    {
        $sport = Sport::factory()->create();

        foreach (['actingAsOwner', 'actingAsCustomer'] as $actingAs) {
            $this->{$actingAs}();

            $this->postJson('/api/sports', ['name' => 'Squash'])->assertForbidden();
            $this->putJson("/api/sports/{$sport->id}", ['name' => 'Squash'])->assertForbidden();
            $this->deleteJson("/api/sports/{$sport->id}")->assertForbidden();
        }

        $this->assertDatabaseMissing('sports', ['name' => 'Squash']);
        $this->assertNotSoftDeleted($sport);
    }

    public function test_sport_names_must_be_unique(): void
    {
        $this->actingAsAdmin();
        Sport::factory()->create(['name' => 'Pickleball']);

        $this->postJson('/api/sports', ['name' => 'Pickleball'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_admin_can_update_a_sport(): void
    {
        $this->actingAsAdmin();
        $sport = Sport::factory()->create(['name' => 'Padel']);

        $this->putJson("/api/sports/{$sport->id}", ['name' => 'Padel Tennis'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Padel Tennis')
            ->assertJsonPath('data.slug', 'padel-tennis');
    }

    public function test_admin_can_keep_the_same_name_when_updating(): void
    {
        $this->actingAsAdmin();
        $sport = Sport::factory()->create(['name' => 'Volleyball']);

        $this->putJson("/api/sports/{$sport->id}", ['name' => 'Volleyball', 'description' => 'Indoor'])
            ->assertOk()
            ->assertJsonPath('data.description', 'Indoor');
    }

    public function test_admin_can_delete_a_sport(): void
    {
        $this->actingAsAdmin();
        $sport = Sport::factory()->create();

        $this->deleteJson("/api/sports/{$sport->id}")->assertOk();

        $this->assertSoftDeleted($sport);
    }

    public function test_missing_sport_returns_404(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/sports/999')->assertNotFound();
        $this->putJson('/api/sports/999', ['name' => 'X'])->assertNotFound();
        $this->deleteJson('/api/sports/999')->assertNotFound();
    }
}
