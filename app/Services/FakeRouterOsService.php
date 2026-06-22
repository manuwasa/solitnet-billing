<?php

namespace App\Services;

use App\Models\Router;

/**
 * In-memory fake of RouterOsService for demo / UI testing WITHOUT a real MikroTik.
 *
 * Enable with MIKROTIK_FAKE=true in .env. Bound over RouterOsService in
 * AppServiceProvider. Read commands (print) return canned sample data; write
 * commands (add/set/remove/...) are no-ops that report success.
 *
 * This does NOT emulate real RouterOS behaviour — changes are not persisted.
 * Use it to click through the UI, demo, and screenshot. For real verification
 * use a CHR VM (see docs/06-SETUP-DEPLOY.md).
 */
class FakeRouterOsService extends RouterOsService
{
    public function __construct()
    {
        // Intentionally do NOT call parent (no real socket/client needed).
    }

    public function connectRouter(Router $router): bool
    {
        return true;
    }

    public function connectRaw(string $host, string $user, string $password, int $port = 8728, bool $ssl = false): bool
    {
        return true;
    }

    public function connected(): bool
    {
        return true;
    }

    public function disconnect(): void
    {
        // no-op
    }

    public function comm(string $command, array $args = []): array
    {
        $command = rtrim($command, '/');

        // Write/action commands → success no-op.
        foreach (['/add', '/set', '/remove', '/enable', '/disable', '/reset-counters', '/reboot', '/shutdown'] as $verb) {
            if (str_ends_with($command, $verb)) {
                return [];
            }
        }

        $data = match ($command) {
            '/system/identity/print'          => [['name' => 'Demo-CHR']],
            '/system/resource/print'          => $this->resource(),
            '/system/routerboard/print'       => [['model' => 'CHR', 'serial-number' => 'FAKE0001', 'current-firmware' => '7.15']],
            '/ppp/secret/print'               => $this->pppSecrets(),
            '/ppp/profile/print'              => $this->pppProfiles(),
            '/ppp/active/print'               => $this->pppActive(),
            '/ip/hotspot/user/print'          => $this->hotspotUsers(),
            '/ip/hotspot/user/profile/print'  => $this->hotspotProfiles(),
            '/ip/hotspot/print'               => [['name' => 'hotspot1'], ['name' => 'hotspot2']],
            '/ip/hotspot/active/print'        => $this->hotspotActive(),
            '/ip/hotspot/host/print'          => $this->hotspotHosts(),
            '/ip/hotspot/ip-binding/print'    => $this->ipBindings(),
            '/ip/hotspot/cookie/print'        => $this->cookies(),
            '/system/scheduler/print'         => $this->schedulers(),
            '/system/script/print'            => $this->scripts(),
            '/ip/dhcp-server/lease/print'     => $this->dhcpLeases(),
            '/interface/print'                => $this->interfaces(),
            '/log/print'                      => $this->logs(),
            default                           => [],
        };

        return $this->applyFilters($data, $args);
    }

    // ─── generic RouterOS-style filtering (?field => value) ────────────────────

    private function applyFilters(array $rows, array $args): array
    {
        foreach ($args as $key => $value) {
            if (! str_starts_with((string) $key, '?')) {
                continue; // skip =.proplist etc.
            }
            $field = ltrim($key, '?');
            if ($field === '' || str_starts_with($field, '~')) {
                continue; // skip negation queries
            }
            $rows = array_values(array_filter($rows, function ($r) use ($field, $value) {
                if (! array_key_exists($field, $r)) {
                    return false;
                }
                // topics/comment use substring match; others exact.
                if (in_array($field, ['topics', 'comment'], true)) {
                    return str_contains((string) $r[$field], (string) $value);
                }
                return (string) $r[$field] === (string) $value;
            }));
        }
        return $rows;
    }

    // ─── sample datasets ───────────────────────────────────────────────────────

    private function resource(): array
    {
        return [[
            'cpu-load'      => '12',
            'free-memory'   => (string) (128 * 1024 * 1024),
            'total-memory'  => (string) (256 * 1024 * 1024),
            'uptime'        => '3d4h12m',
            'version'       => '7.15 (stable)',
            'board-name'    => 'CHR',
            'architecture-name' => 'x86_64',
        ]];
    }

    private function pppSecrets(): array
    {
        return [
            ['.id' => '*1', 'name' => 'budi',  'password' => 'budi123',  'profile' => 'paket-10mbps', 'service' => 'pppoe', 'comment' => '12/07/2026', 'disabled' => 'false'],
            ['.id' => '*2', 'name' => 'sari',  'password' => 'sari123',  'profile' => 'paket-20mbps', 'service' => 'pppoe', 'comment' => '28/06/2026', 'disabled' => 'false'],
            ['.id' => '*3', 'name' => 'andi',  'password' => 'andi123',  'profile' => 'isolir',       'service' => 'pppoe', 'comment' => '01/06/2026', 'disabled' => 'false'],
            ['.id' => '*4', 'name' => 'rina',  'password' => 'rina123',  'profile' => 'paket-10mbps', 'service' => 'pppoe', 'comment' => '15/07/2026', 'disabled' => 'true'],
        ];
    }

    private function pppProfiles(): array
    {
        return [
            ['.id' => '*1', 'name' => 'paket-10mbps', 'rate-limit' => '10M/10M', 'local-address' => '10.0.0.1', 'remote-address' => 'pool-10'],
            ['.id' => '*2', 'name' => 'paket-20mbps', 'rate-limit' => '20M/20M', 'local-address' => '10.0.0.1', 'remote-address' => 'pool-20'],
            ['.id' => '*3', 'name' => 'isolir',       'rate-limit' => '1k/1k',   'local-address' => '10.9.9.1', 'remote-address' => 'pool-isolir'],
        ];
    }

    private function pppActive(): array
    {
        return [
            ['.id' => '*1', 'name' => 'budi', 'address' => '10.0.0.21', 'uptime' => '2h13m', 'caller-id' => 'AA:BB:CC:00:11:22', 'service' => 'pppoe'],
            ['.id' => '*2', 'name' => 'sari', 'address' => '10.0.0.34', 'uptime' => '5h02m', 'caller-id' => 'AA:BB:CC:33:44:55', 'service' => 'pppoe'],
        ];
    }

    private function hotspotUsers(): array
    {
        return [
            ['.id' => '*1', 'name' => 'vc4821', 'password' => 'vc4821', 'profile' => '1jam',  'server' => 'hotspot1', 'uptime' => '12m30s', 'limit-uptime' => '1h', 'bytes-in' => '4500000', 'bytes-out' => '12000000', 'comment' => 'batch1-101-07.10.26', 'disabled' => 'false'],
            ['.id' => '*2', 'name' => 'vc9930', 'password' => 'vc9930', 'profile' => '1jam',  'server' => 'hotspot1', 'uptime' => '0s',     'limit-uptime' => '1h', 'comment' => 'batch1-101-07.10.26', 'disabled' => 'false'],
            ['.id' => '*3', 'name' => 'vc1175', 'password' => 'vc1175', 'profile' => '1hari', 'server' => 'hotspot1', 'uptime' => '3h10m',  'limit-uptime' => '1d', 'bytes-in' => '88000000', 'bytes-out' => '210000000', 'comment' => 'batch2-204-07.11.26', 'disabled' => 'false'],
            ['.id' => '*4', 'name' => 'exp001', 'password' => 'exp001', 'profile' => '1jam',  'server' => 'hotspot1', 'uptime' => '1h',     'limit-uptime' => '1s', 'comment' => 'batch1-101-07.10.26', 'disabled' => 'false'],
        ];
    }

    private function hotspotProfiles(): array
    {
        // on-login encodes: ...,...,price,validity,sprice,...,lock  (parsed by VoucherController)
        return [
            ['.id' => '*1', 'name' => '1jam',  'rate-limit' => '3M/3M',  'shared-users' => '1', 'on-login' => ',,2000,1h,2500,,Enable'],
            ['.id' => '*2', 'name' => '1hari', 'rate-limit' => '5M/5M',  'shared-users' => '1', 'on-login' => ',,5000,1d,6000,,Enable'],
            ['.id' => '*3', 'name' => '7hari', 'rate-limit' => '10M/10M','shared-users' => '2', 'on-login' => ',,25000,7d,30000,,Enable'],
        ];
    }

    private function hotspotActive(): array
    {
        return [
            ['.id' => '*1', 'user' => 'vc4821', 'address' => '10.5.50.21', 'mac-address' => 'DE:AD:BE:EF:00:01', 'uptime' => '12m30s'],
            ['.id' => '*2', 'user' => 'vc1175', 'address' => '10.5.50.37', 'mac-address' => 'DE:AD:BE:EF:00:02', 'uptime' => '3h10m'],
        ];
    }

    private function hotspotHosts(): array
    {
        return [
            ['.id' => '*1', 'mac-address' => 'DE:AD:BE:EF:00:01', 'address' => '10.5.50.21', 'to-address' => '10.5.50.21', 'server' => 'hotspot1', 'authorized' => 'true', 'bypassed' => 'false'],
            ['.id' => '*2', 'mac-address' => 'DE:AD:BE:EF:00:09', 'address' => '10.5.50.99', 'to-address' => '10.5.50.99', 'server' => 'hotspot1', 'authorized' => 'false', 'bypassed' => 'false'],
        ];
    }

    private function ipBindings(): array
    {
        return [
            ['.id' => '*1', 'mac-address' => 'AA:11:22:33:44:55', 'address' => '10.5.50.10', 'type' => 'bypassed', 'comment' => 'CCTV', 'disabled' => 'false'],
        ];
    }

    private function cookies(): array
    {
        return [
            ['.id' => '*1', 'user' => 'vc4821', 'mac-address' => 'DE:AD:BE:EF:00:01', 'expires-in' => '20h'],
        ];
    }

    private function schedulers(): array
    {
        $next = date('M/d/Y', strtotime('+20 days'));
        return [
            ['.id' => '*1', 'name' => 'budi', 'start-date' => date('M/d/Y'), 'start-time' => '00:00:00', 'interval' => '30d', 'next-run' => $next, 'disabled' => 'false'],
            ['.id' => '*2', 'name' => 'sari', 'start-date' => date('M/d/Y'), 'start-time' => '00:00:00', 'interval' => '30d', 'next-run' => date('M/d/Y', strtotime('+5 days')), 'disabled' => 'false'],
        ];
    }

    private function scripts(): array
    {
        // Sales records: name = date-|-time-|-user-|-price-|-address-|-mac-|-validity-|-profile-|-comment
        // owner = monYYYY, comment = mikhmon
        $owner = strtolower(date('M')) . date('Y');
        $rows = [];
        for ($i = 1; $i <= 6; $i++) {
            $day  = str_pad((string) (($i * 3) % 28 + 1), 2, '0', STR_PAD_LEFT);
            $date = strtolower(date('M')) . '/' . $day . '/' . date('Y');
            $price = [2000, 5000, 25000][$i % 3];
            $prof  = ['1jam', '1hari', '7hari'][$i % 3];
            $rows[] = [
                '.id'     => '*' . $i,
                'name'    => "{$date}-|-08:0{$i}:00-|-vc{$i}00{$i}-|-{$price}-|-10.5.50.{$i}-|-DE:AD:00:00:0{$i}-|-{$prof}-|-{$prof}-|-mikhmon",
                'owner'   => $owner,
                'source'  => $date,
                'comment' => 'mikhmon',
            ];
        }
        return $rows;
    }

    private function dhcpLeases(): array
    {
        return [
            ['.id' => '*1', 'address' => '192.168.88.10', 'mac-address' => 'AA:BB:CC:11:22:33', 'host-name' => 'laptop-budi', 'status' => 'bound', 'expires-after' => '23h'],
            ['.id' => '*2', 'address' => '192.168.88.11', 'mac-address' => 'AA:BB:CC:44:55:66', 'host-name' => 'hp-sari',     'status' => 'bound', 'expires-after' => '20h'],
        ];
    }

    private function interfaces(): array
    {
        return [
            ['.id' => '*1', 'name' => 'ether1', 'type' => 'ether', 'running' => 'true', 'rx-byte' => '1500000000', 'tx-byte' => '800000000'],
            ['.id' => '*2', 'name' => 'ether2', 'type' => 'ether', 'running' => 'true', 'rx-byte' => '500000000',  'tx-byte' => '300000000'],
        ];
    }

    private function logs(): array
    {
        return [
            ['time' => date('H:i:s'), 'topics' => 'hotspot,info', 'message' => 'vc4821 logged in'],
            ['time' => date('H:i:s'), 'topics' => 'hotspot,info', 'message' => 'vc1175 logged in'],
            ['time' => date('H:i:s'), 'topics' => 'system,info',  'message' => 'fake log entry'],
        ];
    }
}
