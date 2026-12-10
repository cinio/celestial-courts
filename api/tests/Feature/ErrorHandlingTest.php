<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_api_route_returns_json_404(): void
    {
        $this->getJson('/api/does-not-exist')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);
    }

    public function test_missing_model_returns_404_without_naming_the_model(): void
    {
        $this->actingAsCustomer();

        $response = $this->getJson('/api/facilities/999999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);

        $this->assertStringNotContainsString('App\\Models', $response->getContent());
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/auth/me')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }

    public function test_validation_errors_return_422_with_field_errors(): void
    {
        $this->postJson('/api/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['email', 'password']]);
    }

    public function test_malformed_json_returns_400(): void
    {
        $this->call('POST', '/api/auth/login', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], '{"email": ')
            ->assertStatus(400)
            ->assertJsonPath('message', 'Invalid JSON request body.');
    }

    public function test_server_errors_hide_details_when_debug_is_off(): void
    {
        config(['app.debug' => false]);
        Route::get('/api/_test/boom', fn () => throw new \RuntimeException('SQLSTATE secret details'));

        $response = $this->getJson('/api/_test/boom')
            ->assertStatus(500)
            ->assertExactJson(['message' => 'Server error.']);

        $this->assertStringNotContainsString('secret', $response->getContent());
    }

    public function test_server_errors_include_debug_details_when_debug_is_on(): void
    {
        config(['app.debug' => true]);
        Route::get('/api/_test/boom', fn () => throw new \RuntimeException('boom'));

        $this->getJson('/api/_test/boom')
            ->assertStatus(500)
            ->assertJsonPath('message', 'Server error.')
            ->assertJsonPath('debug.message', 'boom');
    }

    public function test_unauthenticated_requests_get_json_401_without_an_accept_header(): void
    {
        $this->get('/api/sports')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }
}
