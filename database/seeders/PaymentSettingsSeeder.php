<?php

namespace Database\Seeders;

use App\Models\PaymentSetting;
use Illuminate\Database\Seeder;

/**
 * Default settings — copied verbatim from the legacy db/schema.sql INSERT.
 * Uses firstOrCreate so existing values are never overwritten (idempotent).
 */
class PaymentSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $waMessage = "Halo *{name}*,\n\nPaket WiFi Anda (*{profile}*) akan berakhir pada *{expiry_date}*.\n\n"
            . "Silakan lakukan pembayaran untuk memperpanjang:\n\n"
            . "\u{1F4B0} Total: *{currency} {amount}*\n"
            . "\u{1F517} Link Bayar: {payment_url}\n\n"
            . "Link berlaku 24 jam. Layanan aktif otomatis setelah pembayaran dikonfirmasi.\n\n"
            . "Terima kasih! \u{1F64F}";

        $waSuccess = "Halo *{name}*,\n\n\u{2705} Pembayaran *{currency} {amount}* telah diterima!\n\n"
            . "Akun PPPoE Anda (*{username}*) sudah aktif kembali.\n\nTerima kasih! \u{1F64F}";

        $defaults = [
            'midtrans_server_key'    => '',
            'midtrans_client_key'    => '',
            'midtrans_is_production' => '0',
            'xendit_secret_key'      => '',
            'xendit_callback_token'  => '',
            'tripay_api_key'         => '',
            'tripay_private_key'     => '',
            'tripay_merchant_code'   => '',
            'tripay_is_production'   => '0',
            'wablas_token'           => '',
            'wablas_domain'          => 'solo.wablas.com',
            'app_url'                => '',
            'default_gateway'        => 'midtrans',
            'notify_days_before'     => '3',
            'isolir_profile'         => 'isolir',
            'cron_key'               => '',
            'wa_message_template'    => $waMessage,
            'wa_success_template'    => $waSuccess,
        ];

        foreach ($defaults as $key => $value) {
            PaymentSetting::firstOrCreate(['setting_key' => $key], ['setting_value' => $value]);
        }
    }
}
