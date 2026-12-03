<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationMembership
{
    public function handle(Request $request, Closure $next): Response
    {
        $organization = Organization::query()->findOrFail($request->route('organization'));
        $membership = $organization->memberships()
            ->where('user_id', $request->user()->id)
            ->first();

        abort_unless($membership, 404);

        $request->attributes->set('current_organization', $organization);
        $request->attributes->set('current_membership', $membership);

        return $next($request);
    }
}
