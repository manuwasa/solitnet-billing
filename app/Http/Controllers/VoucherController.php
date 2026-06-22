<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConnectsToRouter;
use App\Models\PaymentSetting;
use App\Models\VoucherPreset;
use Illuminate\Http\Request;

/**
 * Hotspot voucher bulk-generator, ported verbatim from hotspot/generateuser.php.
 * User modes: "up" (user+password separate), "vc" (user=password voucher code).
 * Character sets: lower, upper, upplow, mix, mix1, mix2, num.
 */
class VoucherController extends Controller
{
    use ConnectsToRouter;

    public function index(Request $request)
    {
        $genprof = (string) $request->query('genprof', '');

        $this->bootRouter();
        $profiles = [];
        $servers = [];
        $profileMeta = null;

        if ($this->connected) {
            $profiles = $this->ros->comm('/ip/hotspot/user/profile/print');
            $servers = $this->ros->comm('/ip/hotspot/print');

            if ($genprof !== '') {
                $rows = $this->ros->comm('/ip/hotspot/user/profile/print', ['?name' => $genprof]);
                if ($rows) {
                    $profileMeta = $this->extractProfileMeta($rows[0]);
                }
            }
            $this->disconnectRouter();
        }

        $lastGen = session('last_voucher_gen');
        $presets = VoucherPreset::orderBy('name')->get();

        return view('vouchers.generate', [
            'profiles' => $profiles,
            'servers' => $servers,
            'genprof' => $genprof,
            'profileMeta' => $profileMeta,
            'lastGen' => $lastGen,
            'presets' => $presets,
            'connected' => $this->connected,
            'router' => $this->activeRouter,
        ]);
    }

    /** POST /vouchers/presets — save current voucher params as a Quick Print preset. */
    public function savePreset(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'server' => 'nullable|string|max:64',
            'profile' => 'required|string|max:100',
            'qty' => 'required|integer|min:1|max:500',
            'user' => 'required|in:up,vc',
            'userl' => 'required|integer|min:3|max:8',
            'prefix' => 'nullable|string|max:6',
            'char' => 'required|in:lower,upper,upplow,mix,mix1,mix2,num',
            'timelimit' => 'nullable|string|max:20',
            'datalimit' => 'nullable|integer|min:0',
            'mbgb' => 'nullable|integer',
            'adcomment' => 'nullable|string|max:100',
        ]);

        VoucherPreset::create([
            'name' => $data['name'],
            'server' => $data['server'] ?: 'all',
            'profile' => $data['profile'],
            'qty' => $data['qty'],
            'user_mode' => $data['user'],
            'userl' => $data['userl'],
            'prefix' => $data['prefix'] ?? null,
            'char_type' => $data['char'],
            'timelimit' => $data['timelimit'] ?? null,
            'datalimit' => $data['datalimit'] ?? null,
            'mbgb' => $data['mbgb'] ?? 1048576,
            'comment' => $data['adcomment'] ?? null,
        ]);

        return back()->with('ok', "Quick Print \"{$data['name']}\" disimpan.");
    }

    /** DELETE /vouchers/presets/{preset} — remove a Quick Print preset. */
    public function deletePreset(VoucherPreset $preset)
    {
        $name = $preset->name;
        $preset->delete();

        return back()->with('ok', "Quick Print \"{$name}\" dihapus.");
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'qty' => 'required|integer|min:1|max:500',
            'server' => 'required|string|max:64',
            'user' => 'required|in:up,vc',
            'userl' => 'required|integer|min:3|max:8',
            'prefix' => 'nullable|string|max:6',
            'char' => 'required|in:lower,upper,upplow,mix,mix1,mix2,num',
            'profile' => 'required|string|max:100',
            'timelimit' => 'nullable|string|max:20',
            'datalimit' => 'nullable|integer|min:0',
            'mbgb' => 'nullable|integer',
            'adcomment' => 'nullable|string|max:100',
        ]);

        $qty = (int) $data['qty'];
        $server = $data['server'];
        $userMode = $data['user'];
        $userl = (int) $data['userl'];
        $prefix = $data['prefix'] ?? '';
        $char = $data['char'];
        $profile = $data['profile'];
        $timelimit = $data['timelimit'] ?: '0';
        $datalimit = ((int) ($data['datalimit'] ?? 0)) * ((int) ($data['mbgb'] ?? 1048576));
        $adcomment = $data['adcomment'] ?? '';

        $this->bootRouter();
        if (! $this->connected) {
            return back()->withInput()->with('err', 'Router tidak terhubung.');
        }

        // Fetch profile on-login to get price/validity/lock
        $rows = $this->ros->comm('/ip/hotspot/user/profile/print', ['?name' => $profile]);
        $onLogin = $rows[0]['on-login'] ?? '';
        $parts = explode(',', $onLogin);
        $getvalid = $parts[3] ?? '';
        $getprice = $parts[2] ?? '0';
        $getsprice = $parts[4] ?? '0';
        $getlock = $parts[6] ?? 'Disable';

        $commt = ($adcomment !== '' ? $adcomment : '').'-'.rand(100, 999).'-'.date('m.d.y');
        $genCode = 'vc'.rand(100, 999);

        [$usernames, $passwords] = $this->generateCodes($qty, $userMode, $userl, $prefix, $char);

        foreach ($usernames as $i => $uname) {
            $pass = $passwords[$i] ?? $uname;
            $this->ros->comm('/ip/hotspot/user/add', [
                'server' => $server,
                'name' => $uname,
                'password' => $pass,
                'profile' => $profile,
                'limit-uptime' => $timelimit === '0' ? '' : $timelimit,
                'limit-bytes-total' => $datalimit === 0 ? '' : (string) $datalimit,
                'comment' => $commt,
            ]);
        }

        $this->disconnectRouter();

        session()->put('last_voucher_gen', [
            'code' => $genCode,
            'date' => date('m.d.y'),
            'profile' => $profile,
            'validity' => $getvalid,
            'price' => $getprice,
            'sprice' => $getsprice,
            'timelimit' => $timelimit === '0' ? '-' : $timelimit,
            'datalimit' => $datalimit === 0 ? '-' : $this->formatBytes($datalimit),
            'lock' => $getlock,
            'qty' => $qty,
            'commt' => $commt,
            'users' => array_map(null, $usernames, $passwords),
        ]);

        if ($qty === 1) {
            return redirect()->route('vouchers.print', ['commt' => $commt]);
        }

        return redirect()->route('vouchers.index')->with('ok', "{$qty} voucher berhasil dibuat.");
    }

    /**
     * GET /vouchers/batches — browse generated voucher batches grouped by comment,
     * with reprint links. Port of the legacy "Vouchers" menu (users-by-profile).
     */
    public function batches(Request $request)
    {
        $filterProfile = (string) $request->query('profile', 'all');

        $this->bootRouter();
        $batches = [];
        $profiles = [];
        if ($this->connected) {
            $profiles = $this->ros->comm('/ip/hotspot/user/profile/print');
            $args = ($filterProfile !== '' && $filterProfile !== 'all') ? ['?profile' => $filterProfile] : [];
            $users = $this->ros->comm('/ip/hotspot/user/print', $args);
            $this->disconnectRouter();

            // Group by comment (the batch id). Skip users with no comment.
            foreach ($users as $u) {
                $comment = trim($u['comment'] ?? '');
                if ($comment === '') {
                    continue;
                }
                if (! isset($batches[$comment])) {
                    $batches[$comment] = [
                        'comment' => $comment,
                        'profile' => $u['profile'] ?? '-',
                        'count' => 0,
                        'used' => 0,
                    ];
                }
                $batches[$comment]['count']++;
                if (! empty($u['uptime']) && $u['uptime'] !== '0s' && $u['uptime'] !== '00:00:00') {
                    $batches[$comment]['used']++;
                }
            }
            // newest comments first (comment ends with -mm.dd.yy)
            krsort($batches);
        }

        return view('vouchers.batches', [
            'batches' => array_values($batches),
            'profiles' => $profiles,
            'filter' => $filterProfile,
            'connected' => $this->connected,
            'router' => $this->activeRouter,
        ]);
    }

    /** Print preview page (A4 default layout). */
    public function print(Request $request)
    {
        $commt = (string) $request->query('commt', '');
        $small = $request->boolean('small');
        $thermal = $request->boolean('thermal');
        $qr = $request->boolean('qr');

        $this->bootRouter();
        $users = [];
        $lastGen = session('last_voucher_gen');

        if ($this->connected && $commt !== '') {
            $users = $this->ros->comm('/ip/hotspot/user/print', ['?comment' => $commt]);

            // Reprint of an OLD batch: session lastGen won't match. Rebuild meta
            // from the batch's actual profile so validity/price still print.
            if (! empty($users) && ($lastGen['commt'] ?? null) !== $commt) {
                $profileName = $users[0]['profile'] ?? '';
                $meta = null;
                if ($profileName !== '') {
                    $rows = $this->ros->comm('/ip/hotspot/user/profile/print', ['?name' => $profileName]);
                    if (! empty($rows[0])) {
                        $meta = $this->extractProfileMeta($rows[0]);
                    }
                }
                $lastGen = [
                    'profile' => $profileName,
                    'validity' => $meta['validity'] ?? '-',
                    'price' => $meta['price'] ?? '0',
                    'sprice' => $meta['sprice'] ?? '0',
                    'timelimit' => ($users[0]['limit-uptime'] ?? '0') ?: '-',
                    'datalimit' => (! empty($users[0]['limit-bytes-total']) && $users[0]['limit-bytes-total'] !== '0')
                        ? $this->formatBytes((int) $users[0]['limit-bytes-total']) : '-',
                    'commt' => $commt,
                ];
            }

            $this->disconnectRouter();
        }

        $template = 'vouchers.print';
        if ($small) {
            $template = 'vouchers.print_small';
        }
        if ($thermal) {
            $template = 'vouchers.print_thermal';
        }

        $s = PaymentSetting::allSettings();
        $brand = [
            'title' => ($s['voucher_title'] ?? '') ?: (($s['company_name'] ?? '') ?: 'Hotspot'),
            'footer' => $s['voucher_footer'] ?? '',
            'logo' => (! empty($s['company_logo']) && file_exists(public_path($s['company_logo']))) ? $s['company_logo'] : '',
            'show_price' => ($s['voucher_show_price'] ?? '1') === '1',
            'currency' => ($s['currency'] ?? '') ?: 'Rp',
            'phone' => $s['company_phone'] ?? '',
        ];

        return view($template, [
            'users' => $users,
            'commt' => $commt,
            'qr' => $qr,
            'lastGen' => $lastGen,
            'brand' => $brand,
            'connected' => $this->connected,
        ]);
    }

    // ─── helpers ──────────────────────────────────────────────────────────────

    private function generateCodes(int $qty, string $mode, int $userl, string $prefix, string $char): array
    {
        $usernames = [];
        $passwords = [];
        $a = [1 => 0, 0, 1, 2, 2, 3, 3, 4, 4];  // shuf offsets for vc mode

        for ($i = 0; $i < $qty; $i++) {
            if ($mode === 'up') {
                $u = $prefix.$this->genCode($userl, $char, false);
                $p = randN($userl);
            } else {
                // vc mode: user=password
                $shuf = $userl - ($a[$userl] ?? 0);
                if (in_array($char, ['mix', 'mix1', 'mix2', 'num'])) {
                    $u = $prefix.$this->genCode($userl, $char, true);
                } else {
                    $suffix = match (true) {
                        $userl === 3 => randN(1),
                        $userl <= 5 => randN(2),
                        $userl <= 7 => randN(3),
                        default => randN(4),
                    };
                    $u = $prefix.$this->genCode($shuf, $char, false).$suffix;
                }
                $p = $u;
            }
            $usernames[] = $u;
            $passwords[] = $p;
        }

        return [$usernames, $passwords];
    }

    private function genCode(int $len, string $char, bool $pure): string
    {
        return match ($char) {
            'lower' => randLC($len),
            'upper' => randUC($len),
            'upplow' => randULC($len),
            'mix' => randNLC($len),
            'mix1' => randNUC($len),
            'mix2' => randNULC($len),
            'num' => randN($len),
            default => randLC($len),
        };
    }

    private function extractProfileMeta(array $row): array
    {
        $parts = explode(',', $row['on-login'] ?? '');

        return [
            'price' => $parts[2] ?? '0',
            'sprice' => $parts[4] ?? '0',
            'validity' => $parts[3] ?? '-',
            'lock' => $parts[6] ?? 'Disable',
        ];
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return round($bytes / 1073741824, 2).' GB';
        }

        return round($bytes / 1048576, 2).' MB';
    }
}
