<?php

namespace App\Console\Commands;

use App\Models\PaymentCustomer;
use App\Models\PaymentNotificationLog;
use App\Models\PaymentSetting;
use App\Models\PaymentTransaction;
use App\Models\Router;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Tenancy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * Imports data from the legacy Mikhmon install into the Laravel app.
 *
 *  - Routers: parsed from the flat-file include/config.php (the delimiter format
 *    used by Mikhmon). Each API password is XOR-decrypted then re-stored (the
 *    Router model re-encrypts it with the Laravel app key).
 *  - Admin login: the `mikhmon` meta-entry's password is XOR-decrypted to
 *    plaintext and re-hashed with bcrypt into a real User.
 *  - Billing data (--with-data): payment_* tables copied from the `legacy` DB
 *    connection (configure LEGACY_DB_* in .env, e.g. the cPanel n1106331_mikhmon DB).
 *
 * Idempotent: re-running updates existing rows rather than duplicating.
 */
class ImportLegacy extends Command
{
    protected $signature = 'solitnet:import-legacy
        {--config= : Path to the legacy include/config.php}
        {--with-data : Also copy payment_* tables from the `legacy` DB connection}';

    protected $description = 'Import routers, admin login, and billing data from the legacy Mikhmon install';

    public function handle(): int
    {
        $configPath = $this->option('config')
            ?: dirname(base_path()) . '/solitnetbilling.putrateknologiindonesia.com/include/config.php';

        if (!is_file($configPath)) {
            $this->error("Legacy config not found at: {$configPath}");
            $this->line('Pass --config=/full/path/to/include/config.php');
            return self::FAILURE;
        }

        // Imported legacy data belongs to the platform's own ISP = the first/internal
        // tenant. Pin it so every created row gets that tenant_id (else rows would be
        // created with tenant_id = NULL and be invisible to the scoped admin panel).
        $tenant = Tenant::orderBy('id')->first();
        $tenancy = app(Tenancy::class);
        if ($tenant) {
            $tenancy->set($tenant->id);
        }

        $this->importRoutersAndAdmin($configPath);

        if ($this->option('with-data')) {
            $this->importBillingData();
        } else {
            $this->line('Skipping billing data (pass --with-data to copy payment_* tables).');
        }

        $tenancy->forget();

        $this->info('Legacy import complete' . ($tenant ? " (tenant: {$tenant->name})" : '') . '.');
        return self::SUCCESS;
    }

    /** Parse the flat-file $data array and import routers + the admin user. */
    private function importRoutersAndAdmin(string $configPath): void
    {
        // The config file simply assigns $data[...] = array(...). Include in a
        // closure-isolated scope and read the resulting $data.
        $data = (static function () use ($configPath) {
            // The legacy file has a browser-guard reading $_SERVER['REQUEST_URI'];
            // provide a harmless value so it doesn't warn/redirect under CLI.
            $_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/import';
            $data = [];
            include $configPath;
            return $data;
        })();

        if (!is_array($data) || empty($data)) {
            $this->warn('No $data array found in legacy config.');
            return;
        }

        // Field => the delimiter that separates the session-name prefix from the value.
        $delims = [
            1 => '!', 2 => '@|@', 3 => '#|#', 4 => '%', 5 => '^',
            6 => '&', 7 => '*', 8 => '(', 9 => ')', 10 => '=', 11 => '@!@',
        ];

        $routerCount = 0;
        foreach ($data as $session => $fields) {
            if ($session === 'mikhmon') {
                $this->importAdmin($fields);
                continue;
            }
            if (!is_array($fields)) {
                continue;
            }

            $val = fn ($i) => isset($fields[$i]) ? $this->afterDelim($fields[$i], $delims[$i]) : '';

            // Field 1 is "host:port"
            [$host, $port] = $this->splitHostPort($val(1));

            Router::updateOrCreate(
                ['session_name' => $session],
                [
                    'host'         => $host,
                    'port'         => $port,
                    'ssl'          => false,
                    'api_user'     => $val(2),
                    'api_password' => $val(3) === '' ? '' : mikhmon_decrypt($val(3)), // plaintext; model re-encrypts
                    'hotspot_name' => $val(4),
                    'dns_name'     => $val(5),
                    'currency'     => $val(6) ?: 'Rp',
                    'auto_reload'  => (int) ($val(7) ?: 10),
                    'interface'    => $val(8),
                    'idle_timeout' => $val(9),
                    'live_report'  => strtolower($val(11)) !== 'disable',
                    'is_active'    => true,
                ]
            );
            $routerCount++;
            $this->line("  router: {$session}  ({$host}:{$port})");
        }

        $this->info("Imported/updated {$routerCount} router(s).");
    }

    /** The `mikhmon` entry holds the admin login: [1]=>'mikhmon<|<USER', [2]=>'mikhmon>|>ENCPASS'. */
    private function importAdmin(array $fields): void
    {
        $user = isset($fields[1]) ? $this->afterDelim($fields[1], '<|<') : '';
        $encPass = isset($fields[2]) ? $this->afterDelim($fields[2], '>|>') : '';
        $plain = $encPass !== '' ? mikhmon_decrypt($encPass) : '';

        if ($user === '') {
            return;
        }

        $email = str_contains($user, '@') ? $user : ($user . '@solitnet.local');
        $admin = User::updateOrCreate(
            ['email' => $email],
            [
                'name'     => $user,
                'password' => Hash::make($plain !== '' ? $plain : \Illuminate\Support\Str::password(20)),
            ]
        );
        // tenant_id isn't fillable on User — set explicitly (bind legacy admin to the imported tenant).
        $admin->tenant_id = app(Tenancy::class)->id();
        $admin->save();
        Role::firstOrCreate(['name' => 'admin']);
        $admin->syncRoles('admin');

        $this->info("Imported admin login '{$user}' as {$email}"
            . ($plain === '' ? ' (could not decrypt password — set to a random one; have them reset it)' : ''));
    }

    /** Copy the four payment_* tables from the `legacy` DB connection. */
    private function importBillingData(): void
    {
        $legacyDb = config('database.connections.legacy.database');
        if (empty($legacyDb)) {
            $this->warn('LEGACY_DB_DATABASE is not configured — skipping billing data copy.');
            return;
        }

        try {
            DB::connection('legacy')->getPdo();
        } catch (\Throwable $e) {
            $this->error('Cannot connect to legacy DB: ' . $e->getMessage());
            return;
        }

        $this->copyTable('payment_settings', fn ($r) => PaymentSetting::updateOrCreate(
            ['setting_key' => $r->setting_key], ['setting_value' => $r->setting_value]
        ));

        $this->copyTable('payment_customers', fn ($r) => PaymentCustomer::updateOrCreate(
            ['router_session' => $r->router_session, 'ppp_username' => $r->ppp_username],
            [
                'phone' => $r->phone, 'active_profile' => $r->active_profile,
                'isolir_profile' => $r->isolir_profile, 'amount' => $r->amount,
            ]
        ));

        $this->copyTable('payment_transactions', fn ($r) => PaymentTransaction::updateOrCreate(
            ['order_id' => $r->order_id], (array) $r
        ));

        $this->copyTable('payment_notification_log', fn ($r) => PaymentNotificationLog::create((array) $r));
    }

    private function copyTable(string $table, callable $upsert): void
    {
        $rows = DB::connection('legacy')->table($table)->get();
        foreach ($rows as $row) {
            $upsert($row);
        }
        $this->line("  copied {$rows->count()} row(s) from {$table}");
    }

    /** Return the part of $value after the first occurrence of $delim. */
    private function afterDelim(string $value, string $delim): string
    {
        $pos = strpos($value, $delim);
        return $pos === false ? $value : substr($value, $pos + strlen($delim));
    }

    /** Split "host:port" → [host, port]; default port 8728. */
    private function splitHostPort(string $hostPort): array
    {
        $hostPort = trim($hostPort);
        $pos = strrpos($hostPort, ':');
        if ($pos === false) {
            return [$hostPort, 8728];
        }
        $host = substr($hostPort, 0, $pos);
        $port = (int) substr($hostPort, $pos + 1);
        return [$host, $port ?: 8728];
    }
}
