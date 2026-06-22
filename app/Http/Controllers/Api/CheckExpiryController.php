<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Public endpoint callable by MikroTik /tool/fetch or an external cron:
 *   GET /api/check-expiry?cron_key=YOUR_KEY
 * Authenticated by the PLATFORM cron key (BILLING_CRON_KEY in .env) — not per-tenant.
 * Optional: the normal Laravel scheduler (schedule:run) already runs this for all tenants.
 */
class CheckExpiryController extends Controller
{
    public function __invoke(Request $request)
    {
        $cronKey  = (string) config('services.billing.cron_key', '');
        $provided = (string) $request->query('cron_key', '');

        if (empty($cronKey) || ! hash_equals($cronKey, $provided)) {
            return response()->json(['error' => 'Unauthorized. Set BILLING_CRON_KEY in .env.'], 403);
        }

        \Artisan::call('billing:check-expiry');
        $output = \Artisan::output();

        return response()->json([
            'success' => true,
            'output'  => trim($output),
            'run_at'  => now()->toDateTimeString(),
        ]);
    }
}
