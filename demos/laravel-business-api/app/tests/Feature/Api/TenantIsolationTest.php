<?php

namespace Tests\Feature\Api;

use App\Models\Customer;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_only_read_customers_from_their_organization(): void
    {
        $user = User::factory()->create();
        $organizationA = Organization::create(['name' => 'Org A', 'slug' => 'org-a', 'status' => 'active']);
        $organizationB = Organization::create(['name' => 'Org B', 'slug' => 'org-b', 'status' => 'active']);
        $organizationA->memberships()->create(['user_id' => $user->id, 'role' => 'owner', 'joined_at' => now()]);
        $customerA = $organizationA->customers()->create(['name' => 'Visible Customer']);
        $customerB = $organizationB->customers()->create(['name' => 'Private Customer']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/organizations/'.$organizationA->id.'/customers/'.$customerA->id)
            ->assertOk()
            ->assertJsonPath('data.name', 'Visible Customer');

        $this->withToken($token)
            ->getJson('/api/v1/organizations/'.$organizationA->id.'/customers/'.$customerB->id)
            ->assertNotFound();

        $this->assertDatabaseHas('customers', ['id' => $customerB->id, 'organization_id' => $organizationB->id]);
    }

    public function test_non_member_cannot_access_an_organization_customer_endpoint(): void
    {
        $user = User::factory()->create();
        $organization = Organization::create(['name' => 'Private Org', 'slug' => 'private-org', 'status' => 'active']);
        $organization->customers()->create(['name' => 'Private Customer']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/organizations/'.$organization->id.'/customers')
            ->assertNotFound();
    }
}
