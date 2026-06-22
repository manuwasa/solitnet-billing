<?php

namespace App\Http\Controllers;

use App\Enums\Gateway;
use App\Enums\TransactionStatus;
use App\Models\PaymentCustomer;
use App\Models\PaymentSetting;
use App\Models\PaymentTransaction;
use App\Services\BillingService;
use App\Services\Tenancy;
use Illuminate\Http\Request;

/**
 * Customer-facing payment landing page — publicly accessible, no auth.
 * Port of payment/index.php + payment/success.php + payment/failed.php.
 */
class PaymentController extends Controller
{
    public function __construct(private BillingService $billing, private Tenancy $tenancy) {}

    /** GET /pay?token=XXX — show payment landing page or redirect to gateway URL. */
    public function show(Request $request)
    {
        $token = trim((string) $request->query('token', ''));
        if (empty($token)) {
            return $this->payError('Link tidak valid.');
        }

        // Token is globally unique → find it without scope, then pin the tenant so
        // settings/customer/gateway all resolve to the transaction's own ISP.
        $tx = $this->tenancy->runWithout(fn () => PaymentTransaction::where('token', $token)->first());
        if (! $tx) {
            return $this->payError('Link pembayaran tidak ditemukan.');
        }
        $this->tenancy->set($tx->tenant_id);
        if ($tx->status === TransactionStatus::Paid) {
            return redirect()->route('payment.success', ['token' => $token]);
        }
        if ($tx->status === TransactionStatus::Failed) {
            return $this->payError('Pembayaran telah dibatalkan atau kadaluarsa.');
        }
        if ($tx->status === TransactionStatus::Pending && $tx->expired_at && now()->greaterThan($tx->expired_at)) {
            $tx->status = TransactionStatus::Expired;
            $tx->save();

            return $this->payError('Link pembayaran sudah kadaluarsa. Hubungi admin untuk link baru.');
        }

        // Already has a gateway URL — redirect immediately
        if (! empty($tx->payment_url)) {
            return redirect()->away($tx->payment_url);
        }

        $settings = PaymentSetting::allSettings();
        $customer = PaymentCustomer::where('router_session', $tx->router_session)
            ->where('ppp_username', $tx->ppp_username)
            ->first();

        $availableGateways = $this->availableGateways($settings);
        $manualEnabled = ($settings['manual_transfer_enabled'] ?? '0') === '1';
        $manualInfo = $settings['manual_transfer_info'] ?? '';

        $error = null;

        // Handle gateway selection form submission
        if ($request->isMethod('POST')) {
            $chosenGw = $request->input('gateway');
            if (! in_array($chosenGw, Gateway::onlineValues(), true)) {
                $chosenGw = $settings['default_gateway'] ?? 'midtrans';
            }

            $tx->gateway = $chosenGw;
            $tx->save();

            $url = $this->billing->createGatewayUrl($tx, $customer, $settings);
            if ($url) {
                $tx->payment_url = $url;
                $tx->save();

                return redirect()->away($url);
            }

            $error = 'Gagal membuat link pembayaran. Coba gateway lain atau hubungi admin.';
        }

        return view('payment.index', compact('tx', 'customer', 'settings', 'availableGateways', 'manualEnabled', 'manualInfo', 'error'));
    }

    /** GET /pay/success?token=XXX */
    public function success(Request $request)
    {
        $token = trim((string) $request->query('token', ''));
        $tx = PaymentTransaction::where('token', $token)->first();

        return view('payment.success', compact('tx'));
    }

    /** GET /pay/failed?token=XXX */
    public function failed(Request $request)
    {
        $token = trim((string) $request->query('token', ''));
        $tx = PaymentTransaction::where('token', $token)->first();

        return view('payment.failed', compact('tx'));
    }

    // ─── helpers ──────────────────────────────────────────────────────────────

    private function availableGateways(array $settings): array
    {
        $out = [];
        if (! empty($settings['midtrans_server_key'])) {
            $out[] = 'midtrans';
        }
        if (! empty($settings['xendit_secret_key'])) {
            $out[] = 'xendit';
        }
        if (! empty($settings['tripay_api_key'])) {
            $out[] = 'tripay';
        }

        return $out;
    }

    private function payError(string $msg)
    {
        return response()->view('payment.error', ['message' => $msg], 400);
    }
}
