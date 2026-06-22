<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Tenant;
use App\Services\Tenancy;
use Illuminate\Http\Request;

/**
 * Resolves the tenant for PUBLIC (unauthenticated) customer pages from a `?t=<slug>`
 * query param and pins it in Tenancy so all queries are tenant-scoped. Without `t`
 * it falls back to the first tenant (the platform's own ISP / Tenant #1) — so
 * single-ISP installs keep working with the bare URL.
 */
trait ResolvesPublicTenant
{
    protected function resolvePublicTenant(Request $request): ?Tenant
    {
        $slug = trim((string) $request->input('t', ''));   // covers ?t= and POSTed t

        $tenant = $slug !== ''
            ? Tenant::where('slug', $slug)->first()
            : Tenant::orderBy('id')->first();

        if ($tenant) {
            app(Tenancy::class)->set($tenant->id);
        }

        return $tenant;
    }
}
