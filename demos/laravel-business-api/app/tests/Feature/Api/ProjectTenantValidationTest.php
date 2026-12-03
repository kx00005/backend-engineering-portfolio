<?php

namespace Tests\Feature\Api;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTenantValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_cannot_reference_a_customer_from_another_organization(): void
    {
        $user = User::factory()->create();
        $organizationA = Organization::create(['name' => 'Org A', 'slug' => 'org-a', 'status' => 'active']);
        $organizationB = Organization::create(['name' => 'Org B', 'slug' => 'org-b', 'status' => 'active']);
        $organizationA->memberships()->create(['user_id' => $user->id, 'role' => 'member', 'joined_at' => now()]);
        $foreignCustomer = $organizationB->customers()->create(['name' => 'Foreign Customer']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/organizations/'.$organizationA->id.'/projects', [
                'name' => 'Cross Tenant Project',
                'code' => 'CROSS-001',
                'customer_id' => $foreignCustomer->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customer_id']);
    }

    public function test_member_can_only_read_projects_from_their_organization(): void
    {
        $user = User::factory()->create();
        $organizationA = Organization::create(['name' => 'Org A', 'slug' => 'org-a', 'status' => 'active']);
        $organizationB = Organization::create(['name' => 'Org B', 'slug' => 'org-b', 'status' => 'active']);
        $organizationA->memberships()->create(['user_id' => $user->id, 'role' => 'member', 'joined_at' => now()]);
        $projectA = $organizationA->projects()->create(['name' => 'Visible Project', 'code' => 'ORG-A-001']);
        $projectB = $organizationB->projects()->create(['name' => 'Private Project', 'code' => 'ORG-B-001']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/organizations/'.$organizationA->id.'/projects/'.$projectA->id)
            ->assertOk()
            ->assertJsonPath('data.name', 'Visible Project');

        $this->withToken($token)
            ->getJson('/api/v1/organizations/'.$organizationA->id.'/projects/'.$projectB->id)
            ->assertNotFound();
    }
}
