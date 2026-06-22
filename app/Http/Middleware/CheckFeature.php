<?php

namespace App\Http\Middleware;

use App\Support\Feature;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks access to a route group when the current tenant's plan lacks the feature.
 * Usage: ->middleware('feature:tickets')
 */
class CheckFeature
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        if (! Feature::has($feature)) {
            abort(403, 'Fitur ini tidak tersedia pada paket Anda. Silakan upgrade.');
        }
        return $next($request);
    }
}
