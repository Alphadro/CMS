<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ApiErrorResponsesTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_resources_return_a_json_404_without_internal_details_even_for_browsers(): void
    {
        $response = $this->get('/api/v1/public/applications/missing?locale=fa', ['Accept' => 'text/html']);

        $response->assertNotFound()->assertJson(['message' => 'Resource not found.']);
        $this->assertStringNotContainsString('App\\Models', $response->getContent());
        $this->assertStringContainsString('application/json', (string) $response->headers->get('Content-Type'));
    }

    public function test_unknown_api_routes_and_methods_return_json(): void
    {
        $this->get('/api/v1/does-not-exist', ['Accept' => 'text/html'])
            ->assertNotFound()->assertJson(['message' => 'Resource not found.']);

        $this->post('/api/v1/public/pages', [], ['Accept' => 'text/html'])
            ->assertStatus(405)->assertJson(['message' => 'Method not allowed.']);
    }

    public function test_unauthenticated_admin_requests_return_json_401_for_browsers_too(): void
    {
        $this->get('/api/v1/admin/pages', ['Accept' => 'text/html'])
            ->assertUnauthorized()->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_validation_errors_use_the_standard_json_shape(): void
    {
        $this->getJson('/api/v1/public/pages')
            ->assertUnprocessable()->assertJsonValidationErrors(['locale']);
    }

    public function test_public_api_is_rate_limited_per_client(): void
    {
        config(['cms.rate_limits.public_api' => 3]);

        for ($i = 0; $i < 3; $i++) {
            $this->getJson('/api/v1/public/categories?locale=fa')->assertOk();
        }

        $this->getJson('/api/v1/public/categories?locale=fa')
            ->assertStatus(429)->assertJsonStructure(['message']);
    }

    public function test_cors_allows_only_configured_origins(): void
    {
        config(['cors.allowed_origins' => ['https://site.example', 'https://admin.example']]);

        $allowed = $this->call('OPTIONS', '/api/v1/public/pages', [], [], [], [
            'HTTP_ORIGIN' => 'https://site.example',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ]);
        $this->assertSame('https://site.example', $allowed->headers->get('Access-Control-Allow-Origin'));

        $denied = $this->call('OPTIONS', '/api/v1/public/pages', [], [], [], [
            'HTTP_ORIGIN' => 'https://evil.example',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ]);
        $this->assertNull($denied->headers->get('Access-Control-Allow-Origin'));
    }
}
