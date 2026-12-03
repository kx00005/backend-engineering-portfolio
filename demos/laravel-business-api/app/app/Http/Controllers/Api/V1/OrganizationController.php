<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrganizationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $organizations = $request->user()->organizations()
            ->where('organizations.status', 'active')
            ->orderBy('organizations.name')
            ->get(['organizations.id', 'organizations.name', 'organizations.slug', 'organizations.status']);

        return response()->json(['data' => $organizations]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
        ]);

        $organization = DB::transaction(function () use ($request, $data): Organization {
            $organization = Organization::create([
                'name' => $data['name'],
                'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(6)),
                'status' => 'active',
            ]);

            $organization->memberships()->create([
                'user_id' => $request->user()->id,
                'role' => 'owner',
                'joined_at' => now(),
            ]);

            return $organization;
        });

        return response()->json([
            'data' => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
                'role' => 'owner',
            ],
        ], 201);
    }
}
