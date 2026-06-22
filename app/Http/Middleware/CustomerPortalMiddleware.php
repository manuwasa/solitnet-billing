<?php

namespace App\Http\Middleware;

use App\Services\Tenancy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CustomerPortalMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $portal = session('customer_portal');
        if (! $portal) {
            return redirect()->route('portal.login')
                ->with('info', 'Silakan masuk terlebih dahulu.');
        }

        // Scope all queries to the customer's tenant.
        if (! empty($portal['tenant_id'])) {
            app(Tenancy::class)->set((int) $portal['tenant_id']);
        }

        return $next($request);
    }
}
