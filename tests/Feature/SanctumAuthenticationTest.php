<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SanctumAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_user_api_rejects_unauthenticated_requests(): void
    {
        $this->getJson('/api/v1/user')->assertUnauthorized();
    }

    public function test_current_user_api_accepts_first_party_session_authentication(): void
    {
        $user = User::query()->create([
            'name' => 'API Manager',
            'email' => 'api-manager@example.org',
            'password' => 'correct-password',
            'role' => UserRole::OrganizationManager,
            'is_active' => true,
        ]);

        $this->actingAs($user, 'web')
            ->withHeader('Origin', 'http://localhost:3000')
            ->getJson('/api/v1/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('name', 'API Manager')
            ->assertJsonPath('email', 'api-manager@example.org');
    }

    public function test_current_user_api_accepts_a_valid_sanctum_personal_access_token(): void
    {
        $user = User::query()->create([
            'name' => 'Token Manager',
            'email' => 'token-manager@example.org',
            'password' => 'correct-password',
            'role' => UserRole::OrganizationManager,
            'is_active' => true,
        ]);

        $token = $user->createToken('automated-test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('email', 'token-manager@example.org');
    }
    public function test_inactive_user_is_rejected_even_with_a_valid_personal_access_token(): void
    {
        $user = User::query()->create([
            'name' => 'Inactive User',
            'email' => 'inactive-api@example.org',
            'password' => 'correct-password',
            'role' => UserRole::OrganizationManager,
            'is_active' => false,
        ]);

        $token = $user->createToken('automated-test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/user')
            ->assertForbidden()
            ->assertJsonPath('message', 'This account is inactive.');
    }

}
