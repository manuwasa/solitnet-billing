<?php

namespace App\Http\Middleware;

use App\Services\Tenancy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the active tenant from the authenticated user and stores it in Tenancy
 * so the TenantScope filters every query. A user with tenant_id = null
 * (super_admin) leaves the tenant unset → sees across tenants (platform level).
 */
class SetTenant
{
    public function __construct(private Tenancy $tenancy) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! is_null($user->tenant_id)) {
            $this->tenancy->set((int) $user->tenant_id);
        }

        return $next($request);
    }
}
