<?php

namespace App\Http\Controllers;

use App\Models\PaymentSetting;
use App\Services\WablasApi;
use Illuminate\Http\Request;

/** Admin: view and update payment_settings key-value store. */
class PaymentSettingController extends Controller
{
    private const KEYS = [
        // ISP info
        'company_name', 'company_phone', 'company_address', 'company_email', 'company_logo',
        // Gateway
        'default_gateway', 'midtrans_server_key', 'midtrans_client_key', 'midtrans_is_production',
        'xendit_secret_key', 'xendit_callback_token',
        'tripay_api_key', 'tripay_private_key', 'tripay_merchant_code', 'tripay_is_production',
        // Manual bank transfer (gateway-less)
        'manual_transfer_enabled', 'manual_transfer_info',
        // WhatsApp
        'wablas_token', 'wablas_domain',
        // Notifications
        'notify_days_before', 'wa_message_template', 'wa_success_template',
        // System (cron_key is platform-level now — see BILLING_CRON_KEY in .env)
        'app_url', 'isolir_profile', 'currency',
        // Voucher customization
        'voucher_title', 'voucher_footer', 'voucher_show_price',
    ];

    public function index()
    {
        $settings = PaymentSetting::allSettings();
        return view('settings.payment', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'settings'   => 'required|array',
            'settings.*' => 'nullable|string|max:2000',
        ]);

        foreach ($data['settings'] as $key => $value) {
            if (in_array($key, self::KEYS, true)) {
                PaymentSetting::put($key, (string) ($value ?? ''));
            }
        }

        return back()->with('ok', 'Pengaturan payment disimpan.');
    }

    /** POST /settings/payment/logo — upload ISP logo to public/uploads (cPanel-safe, no symlink). */
    public function uploadLogo(Request $request)
    {
        $request->validate([
            'logo' => 'required|image|mimes:png,jpg,jpeg,gif,webp|max:1024',
        ]);

        $dir = public_path('uploads');
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        // Remove old logo if present
        $old = PaymentSetting::allSettings()['company_logo'] ?? '';
        if ($old && is_file(public_path($old))) {
            @unlink(public_path($old));
        }

        $ext = $request->file('logo')->getClientOriginalExtension();
        $name = 'logo-' . time() . '.' . $ext;
        $request->file('logo')->move($dir, $name);

        PaymentSetting::put('company_logo', 'uploads/' . $name);

        return back()->with('ok', 'Logo berhasil diunggah.');
    }

    /** POST /settings/payment/test-wa — send a test WhatsApp message to verify Wablas config. */
    public function testWa(Request $request)
    {
        $request->validate(['test_phone' => 'required|string|max:20']);

        $settings = PaymentSetting::allSettings();
        if (empty($settings['wablas_token'])) {
            return back()->with('err', 'Wablas Token belum diisi. Simpan dulu pengaturan.');
        }

        $wa = new WablasApi($settings['wablas_domain'] ?? 'solo.wablas.com', $settings['wablas_token']);
        $company = $settings['company_name'] ?? 'SolitNet';
        $result = $wa->send($request->input('test_phone'), "Tes WhatsApp dari {$company}. Jika Anda menerima pesan ini, konfigurasi Wablas sudah benar. ✅");

        if ($result['success'] ?? false) {
            return back()->with('ok', 'Pesan tes berhasil dikirim ke ' . $request->input('test_phone') . '. Cek WhatsApp Anda.');
        }
        return back()->with('err', 'Gagal kirim. HTTP ' . ($result['http_code'] ?? '?') . '. Cek token & domain Wablas.');
    }
}
