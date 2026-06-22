<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConnectsToRouter;
use App\Models\PaymentCustomer;
use App\Models\PaymentSetting;
use App\Models\Router;
use App\Services\BillingService;
use App\Services\RouterOsService;
use App\Services\WablasApi;
use App\Support\Feature;
use App\Support\Phone;
use Illuminate\Http\Request;

/**
 * Admin actions for customer billing: view/edit billing fields on a PPP secret,
 * manual activate, manual isolir, manual send-link.
 */
class CustomerBillingController extends Controller
{
    use ConnectsToRouter;

    public function __construct(private BillingService $billing) {}

    /**
     * GET /billing/customers — list all payment_customers with their router context.
     */
    public function index()
    {
        $customers = PaymentCustomer::orderBy('router_session')->orderBy('ppp_username')->paginate(50);
        $routers = Router::pluck('session_name', 'id');

        return view('billing.customers', compact('customers', 'routers'));
    }

    /**
     * GET /billing/customers/edit?router_id=1&username=pelanggan1
     */
    public function edit(Request $request)
    {
        $routerId = (int) $request->query('router_id');
        $username = (string) $request->query('username', '');

        $router = Router::findOrFail($routerId);
        $customer = PaymentCustomer::firstOrNew([
            'router_session' => (string) $routerId,
            'ppp_username' => $username,
        ]);

        // Fetch profiles from RouterOS for the dropdowns
        $profiles = [];
        $ros = app(RouterOsService::class);
        if ($ros->connectRouter($router)) {
            $profiles = $ros->comm('/ppp/profile/print');
            $ros->disconnect();
        }

        return view('billing.customer_form', compact('router', 'customer', 'username', 'profiles'));
    }

    /**
     * POST /billing/customers — save customer billing fields.
     */
    public function upsert(Request $request)
    {
        $data = $request->validate([
            'router_id' => 'required|integer|exists:routers,id',
            'ppp_username' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            'amount' => 'nullable|numeric|min:0',
            'active_profile' => 'nullable|string|max:100',
            'isolir_profile' => 'nullable|string|max:100',
        ]);

        $exists = PaymentCustomer::where('router_session', (string) $data['router_id'])
            ->where('ppp_username', $data['ppp_username'])
            ->exists();

        // Enforce the plan's customer limit when registering a NEW billing customer.
        if (! $exists && ! Feature::canAddCustomer()) {
            $limit = Feature::customerLimit();

            return back()->with('err', "Batas paket: maksimal {$limit} pelanggan. Upgrade paket untuk menambah lebih banyak.");
        }

        PaymentCustomer::updateOrCreate(
            [
                'router_session' => (string) $data['router_id'],
                'ppp_username' => $data['ppp_username'],
            ],
            [
                'router_id' => $data['router_id'],
                'phone' => $data['phone'] ?? '',
                'amount' => $data['amount'] ?? 0,
                'active_profile' => $data['active_profile'] ?? '',
                'isolir_profile' => $data['isolir_profile'] ?? '',
            ]
        );

        return redirect()->route('billing.customers')
            ->with('ok', "Data billing {$data['ppp_username']} disimpan.");
    }

    /**
     * POST /billing/activate — activate a customer manually (profile→active, reset scheduler).
     */
    public function activate(Request $request)
    {
        $routerId = (int) $request->input('router_id');
        $username = (string) $request->input('username', '');

        $router = Router::findOrFail($routerId);
        $customer = PaymentCustomer::where('router_session', (string) $routerId)
            ->where('ppp_username', $username)
            ->first();

        if (! $customer || empty($customer->active_profile)) {
            return back()->with('err', 'Data billing pelanggan tidak lengkap (active_profile kosong).');
        }

        $ros = app(RouterOsService::class);
        if (! $ros->connectRouter($router)) {
            return back()->with('err', 'Router tidak dapat dihubungi.');
        }

        $sec = $ros->comm('/ppp/secret/print', ['?name' => $username]);
        if (empty($sec[0]['.id'])) {
            $ros->disconnect();

            return back()->with('err', 'PPP secret tidak ditemukan di router.');
        }

        $ros->comm('/ppp/secret/set', ['.id' => $sec[0]['.id'], 'profile' => $customer->active_profile]);

        $sessions = $ros->comm('/ppp/active/print', ['?name' => $username]);
        foreach ($sessions as $sess) {
            if (! empty($sess['.id'])) {
                $ros->comm('/ppp/active/remove', ['.id' => $sess['.id']]);
            }
        }

        $sch = $ros->comm('/system/scheduler/print', ['?name' => $username]);
        if (! empty($sch[0]['.id'])) {
            $ros->comm('/system/scheduler/set', [
                '.id' => $sch[0]['.id'],
                'start-date' => strtolower(date('M/d/Y')),
                'disabled' => 'no',
            ]);
        }

        $ros->disconnect();

        // WA success notification (same as payment-triggered activation)
        $settings = PaymentSetting::allSettings();
        if (! empty($settings['wablas_token']) && ! empty($customer->phone)) {
            $template = $settings['wa_success_template'] ?? '';
            if (empty($template)) {
                $template = "Halo *{name}*, akun Anda telah diaktifkan!\n\nPaket *{profile}* sudah aktif.\n\nTerima kasih.";
            }
            $msg = str_replace(
                ['{name}', '{username}', '{profile}', '{currency}', '{amount}'],
                [$username, $username, $customer->active_profile, 'Rp', number_format((float) $customer->amount, 0, ',', '.')],
                $template
            );
            $wa = new WablasApi($settings['wablas_domain'] ?? 'solo.wablas.com', $settings['wablas_token']);
            $wa->send($customer->phone, $msg);
        }

        return back()->with('ok', "{$username} diaktifkan (profile → {$customer->active_profile}).");
    }

    /**
     * POST /billing/isolir — manually set a customer to the isolir profile.
     */
    public function isolir(Request $request)
    {
        $routerId = (int) $request->input('router_id');
        $username = (string) $request->input('username', '');

        $router = Router::findOrFail($routerId);
        $settings = PaymentSetting::allSettings();
        $customer = PaymentCustomer::where('router_session', (string) $routerId)
            ->where('ppp_username', $username)
            ->first();

        $isolirProfile = $customer?->isolir_profile ?: ($settings['isolir_profile'] ?? 'isolir');

        $ros = app(RouterOsService::class);
        if (! $ros->connectRouter($router)) {
            return back()->with('err', 'Router tidak dapat dihubungi.');
        }

        $this->billing->isolirUser($ros, $username, $isolirProfile);
        $ros->disconnect();

        return back()->with('ok', "{$username} diisolir (profile → {$isolirProfile}).");
    }

    /**
     * POST /billing/send-link — create/find transaction and send WA payment link.
     */
    public function sendLink(Request $request)
    {
        $routerId = (int) $request->input('router_id');
        $username = (string) $request->input('username', '');

        $router = Router::findOrFail($routerId);
        $customer = PaymentCustomer::where('router_session', (string) $routerId)
            ->where('ppp_username', $username)
            ->firstOrFail();

        if (empty($customer->phone)) {
            return back()->with('err', 'Nomor HP pelanggan belum diisi.');
        }

        $settings = PaymentSetting::allSettings();
        $tx = $this->billing->getOrCreateTransaction(
            (string) $routerId,
            $username,
            $customer->active_profile ?: '',
            (float) $customer->amount,
            $settings['default_gateway'] ?? 'midtrans'
        );

        if (empty($tx->payment_url)) {
            $url = $this->billing->createGatewayUrl($tx, $customer, $settings);
            if ($url) {
                $tx->payment_url = $url;
                $tx->save();
            }
        }

        $ok = $this->billing->sendExpiryReminder($customer, $tx, 'sekarang', $settings);
        if ($ok) {
            $this->billing->logNotification(
                (string) $routerId, $username, $customer->phone, 'manual_send', null, $tx->id
            );

            return back()->with('ok', "Link pembayaran dikirim ke {$customer->phone}.");
        }

        return back()->with('err', 'Gagal kirim via Wablas. Gunakan tombol "Link Bayar" untuk kirim manual (tanpa Wablas).');
    }

    /**
     * POST /billing/confirm-pay — admin confirms a manual transfer was received:
     * marks the transaction paid, reactivates the service, records revenue (and sends
     * WA success only if Wablas is configured). Works with no gateway and no Wablas.
     */
    public function confirmPayment(Request $request)
    {
        $routerId = (int) $request->input('router_id');
        $username = (string) $request->input('username', '');

        Router::findOrFail($routerId); // tenant-scoped guard
        $customer = PaymentCustomer::where('router_session', (string) $routerId)
            ->where('ppp_username', $username)
            ->firstOrFail();

        if (empty($customer->active_profile)) {
            return back()->with('err', 'Profil aktif pelanggan belum diisi (Edit dulu).');
        }

        $settings = PaymentSetting::allSettings();
        $tx = $this->billing->getOrCreateTransaction(
            (string) $routerId,
            $username,
            $customer->active_profile,
            (float) $customer->amount,
            $settings['default_gateway'] ?? 'manual'
        );

        if ($this->billing->activate($tx)) {
            return back()->with('ok', "Pembayaran {$username} dikonfirmasi — layanan aktif & tercatat lunas.");
        }

        return back()->with('err', "Gagal mengaktifkan {$username}. Cek koneksi router & profil aktif.");
    }

    /**
     * POST /billing/manual-link — generate a payment link WITHOUT Wablas, so the admin
     * can copy it or send it from their own WhatsApp (wa.me). Works for tenants that
     * don't use the Wablas API at all.
     */
    public function manualLink(Request $request)
    {
        $routerId = (int) $request->input('router_id');
        $username = (string) $request->input('username', '');

        Router::findOrFail($routerId); // tenant-scoped guard
        $customer = PaymentCustomer::where('router_session', (string) $routerId)
            ->where('ppp_username', $username)
            ->firstOrFail();

        $settings = PaymentSetting::allSettings();
        $tx = $this->billing->getOrCreateTransaction(
            (string) $routerId,
            $username,
            $customer->active_profile ?: '',
            (float) $customer->amount,
            $settings['default_gateway'] ?? 'midtrans'
        );

        // Public payment landing — token identifies the tenant; customer picks gateway there.
        $appUrl = rtrim($settings['app_url'] ?? config('app.url'), '/');
        $payLink = $appUrl.'/pay?token='.urlencode($tx->token);

        // Optional click-to-chat from the admin's OWN WhatsApp (no Wablas account needed).
        $waLink = null;
        if (! empty($customer->phone)) {
            $phone = Phone::normalize($customer->phone);
            $currency = $settings['currency'] ?? 'Rp';
            $amount = number_format((float) $customer->amount, 0, ',', '.');
            $msg = "Halo, tagihan internet Anda {$currency} {$amount}. Silakan bayar di: {$payLink}";
            $waLink = 'https://wa.me/'.$phone.'?text='.urlencode($msg);
        }

        return back()
            ->with('pay_link', $payLink)
            ->with('pay_wa', $waLink)
            ->with('pay_user', $username);
    }
}
