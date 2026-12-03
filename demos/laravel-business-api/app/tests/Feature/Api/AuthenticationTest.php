<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receive_a_personal_access_token(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Demo User',
            'email' => 'demo@example.test',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ])->assertCreated()
            ->assertJsonPath('data.user.email', 'demo@example.test')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonStructure(['data' => ['user' => ['id', 'name', 'email'], 'token']]);
    }

    public function test_authenticated_user_can_create_an_organization_as_owner(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/organizations', ['name' => 'Acme Demo'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Acme Demo')
            ->assertJsonPath('data.role', 'owner');
    }

    public function test_organization_creation_requires_authentication(): void
    {
        $this->postJson('/api/v1/organizations', ['name' => 'No Access'])
            ->assertUnauthorized();
    }
}
