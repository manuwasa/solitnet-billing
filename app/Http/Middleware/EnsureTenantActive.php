<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks a tenant's staff from the panel when the tenant is suspended or its
 * subscription has expired. super_admin (no tenant) and the internal tenant
 * (no expiry) pass through. Redirects to the "subscription blocked" page.
 */
class EnsureTenantActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! is_null($user->tenant_id)) {
            $tenant = $user->tenant;
            if ($tenant && $tenant->accessBlocked() && ! $request->routeIs('tenant.blocked')) {
                return redirect()->route('tenant.blocked');
            }
        }

        return $next($request);
    }
}
