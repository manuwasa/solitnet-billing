<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesPublicTenant;
use App\Models\PaymentSetting;
use App\Services\RouterContext;
use App\Services\RouterOsService;
use Illuminate\Http\Request;

/**
 * Public hotspot voucher status page — a customer enters their voucher code /
 * username and sees their profile, time/quota used, and expiry. No auth.
 * Port of legacy status/status.php (extended with usage details).
 */
class VoucherStatusController extends Controller
{
    use ResolvesPublicTenant;

    public function show(Request $request)
    {
        // Multi-tenant: pin the tenant from ?t=<slug> (falls back to the first ISP).
        $this->resolvePublicTenant($request);

        $username = trim((string) $request->query('user', $request->input('user', '')));
        $user = null;
        $error = null;
        $connected = false;

        if ($username !== '') {
            $router = RouterContext::current();
            if (! $router) {
                $error = 'Tidak ada router terkonfigurasi.';
            } else {
                $ros = app(RouterOsService::class);
                if ($ros->connectRouter($router)) {
                    $connected = true;
                    $rows = $ros->comm('/ip/hotspot/user/print', ['?name' => $username]);
                    $user = $rows[0] ?? null;

                    // Active session (for live uptime)
                    if ($user) {
                        $active = $ros->comm('/ip/hotspot/active/print', ['?user' => $username]);
                        $user['_online'] = ! empty($active[0]);
                        $user['_active_uptime'] = $active[0]['uptime'] ?? null;

                        // Expiry: comment may hold dd/mm/yyyy, else scheduler next-run
                        $comment = $user['comment'] ?? '';
                        if (preg_match('#\d{2}/\d{2}/\d{4}#', $comment, $m)) {
                            $user['_expiry'] = $m[0];
                        } else {
                            $sch = $ros->comm('/system/scheduler/print', ['?name' => $username]);
                            $user['_expiry'] = $sch[0]['next-run'] ?? null;
                        }
                    }
                    $ros->disconnect();
                    if (! $user) {
                        $error = "Voucher / user \"{$username}\" tidak ditemukan.";
                    }
                } else {
                    $error = 'Router tidak dapat dihubungi. Coba lagi nanti.';
                }
            }
        }

        $s = PaymentSetting::allSettings();
        $brand = [
            'title' => ($s['company_name'] ?? '') ?: 'SolitNet',
            'logo'  => (!empty($s['company_logo']) && file_exists(public_path($s['company_logo']))) ? $s['company_logo'] : '',
            'phone' => $s['company_phone'] ?? '',
        ];

        $t = trim((string) $request->input('t', ''));

        return view('public.voucher_status', compact('username', 'user', 'error', 'connected', 'brand', 't'));
    }
}
