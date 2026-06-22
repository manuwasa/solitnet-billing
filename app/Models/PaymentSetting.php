<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Services\Tenancy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Key-value settings store (gateway keys, WA token, templates, cron key…).
 * Port of the legacy `payment_settings` table + getSetting/getSettings/saveSetting helpers.
 *
 * Credential values (gateway secret keys, WA token) are encrypted at rest via the
 * APP_KEY — see self::SECRET_KEYS. Reads transparently decrypt; legacy plaintext rows
 * (written before encryption was added) are returned as-is and get encrypted on next save.
 */
class PaymentSetting extends Model
{
    use BelongsToTenant;

    public $timestamps = false;

    protected $fillable = ['setting_key', 'setting_value'];

    /** Values encrypted at rest. */
    private const SECRET_KEYS = [
        'midtrans_server_key',
        'xendit_secret_key',
        'xendit_callback_token',
        'tripay_api_key',
        'tripay_private_key',
        'wablas_token',
    ];

    /**
     * Per-request settings cache keyed by tenant id. Settings change rarely, so this
     * avoids re-querying the table on every billing action within one request. Keyed by
     * tenant id (never shared across tenants) and busted on put(). Flush in tests via flushCache().
     */
    private static array $cache = [];

    /** Get one setting value (or $default if missing). */
    public static function get(string $key, string $default = ''): string
    {
        $all = static::allSettings();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    /** Get all settings as an associative array (secrets decrypted). */
    public static function allSettings(): array
    {
        $tenantId = app(Tenancy::class)->id() ?? 0;
        if (isset(self::$cache[$tenantId])) {
            return self::$cache[$tenantId];
        }

        $out = [];
        foreach (static::all(['setting_key', 'setting_value']) as $row) {
            $out[$row->setting_key] = self::maybeDecrypt($row->setting_key, $row->setting_value);
        }

        return self::$cache[$tenantId] = $out;
    }

    /** Insert or update a setting (idempotent). Secret keys are encrypted at rest. */
    public static function put(string $key, string $value): void
    {
        $stored = (in_array($key, self::SECRET_KEYS, true) && $value !== '')
            ? Crypt::encryptString($value)
            : $value;

        static::updateOrCreate(['setting_key' => $key], ['setting_value' => $stored]);
        self::$cache = []; // bust memo so the same request sees the new value
    }

    /** Clear the per-request cache (call in test setUp to avoid cross-test bleed). */
    public static function flushCache(): void
    {
        self::$cache = [];
    }

    private static function maybeDecrypt(string $key, ?string $value): string
    {
        if ($value === null || $value === '' || ! in_array($key, self::SECRET_KEYS, true)) {
            return (string) $value;
        }
        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return $value; // legacy plaintext written before encryption was introduced
        }
    }
}
