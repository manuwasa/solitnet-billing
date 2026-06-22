<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConnectsToRouter;
use Illuminate\Http\Request;

class HotspotUserController extends Controller
{
    use ConnectsToRouter;

    public function index(Request $request)
    {
        $this->bootRouter();
        $users = $profiles = [];
        if ($this->connected) {
            $profile = $request->query('profile');
            $args = ($profile && $profile !== 'all') ? ['?profile' => $profile] : [];
            $users    = $this->ros->comm('/ip/hotspot/user/print', $args);
            $profiles = $this->ros->comm('/ip/hotspot/user/profile/print');
            $this->disconnectRouter();
        }
        return view('hotspot.users.index', [
            'users' => $users, 'profiles' => $profiles,
            'filter' => $request->query('profile', 'all'),
            'connected' => $this->connected, 'router' => $this->activeRouter,
        ]);
    }

    public function create()
    {
        $this->bootRouter();
        [$profiles, $servers] = $this->lookups();
        $this->disconnectRouter();
        return view('hotspot.users.form', [
            'user' => null, 'profiles' => $profiles, 'servers' => $servers,
            'connected' => $this->connected, 'router' => $this->activeRouter,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateUser($request, true);
        $this->bootRouter();
        if (! $this->connected) {
            return back()->withInput()->with('err', 'Router tidak terhubung.');
        }

        $params = [
            'server'            => $data['server'] ?: 'all',
            'name'              => $data['name'],
            'password'          => $data['password'] ?? '',
            'profile'           => $data['profile'],
            'disabled'          => 'no',
            'limit-uptime'      => $this->timeLimit($data),
            'limit-bytes-total' => $this->dataLimit($data),
            'comment'           => $this->buildComment($data['name'], $data['password'] ?? '', $data['comment'] ?? ''),
        ];
        $this->ros->comm('/ip/hotspot/user/add', $params);
        $this->disconnectRouter();
        return redirect()->route('hotspot.users.index')->with('ok', "User {$data['name']} ditambahkan.");
    }

    public function edit(Request $request)
    {
        $id = (string) $request->query('id');
        $this->bootRouter();
        abort_unless($this->connected, 503, 'Router tidak terhubung.');
        $rows = $this->ros->comm('/ip/hotspot/user/print', ['?.id' => $id]);
        $user = $rows[0] ?? null;
        abort_if(! $user, 404);
        [$profiles, $servers] = $this->lookups();
        $this->disconnectRouter();
        return view('hotspot.users.form', [
            'user' => $user, 'profiles' => $profiles, 'servers' => $servers,
            'connected' => true, 'router' => $this->activeRouter,
        ]);
    }

    public function update(Request $request)
    {
        $data = $this->validateUser($request, false);
        $id = (string) $request->input('id');
        $this->bootRouter();
        if (! $this->connected) {
            return back()->withInput()->with('err', 'Router tidak terhubung.');
        }
        $set = [
            '.id'               => $id,
            'server'            => $data['server'] ?: 'all',
            'name'              => $data['name'],
            'profile'           => $data['profile'],
            'disabled'          => $request->input('disabled') === 'yes' ? 'yes' : 'no',
            'limit-uptime'      => $this->timeLimit($data),
            'limit-bytes-total' => $this->dataLimit($data),
        ];
        if (! blank($data['password'] ?? null)) {
            $set['password'] = $data['password'];
        }
        $this->ros->comm('/ip/hotspot/user/set', $set);
        $this->disconnectRouter();
        return redirect()->route('hotspot.users.index')->with('ok', "User {$data['name']} diperbarui.");
    }

    public function toggle(Request $request)
    {
        $id = (string) $request->input('id');
        $disabled = $request->input('disabled') === 'yes' ? 'yes' : 'no';
        $this->bootRouter();
        if ($this->connected) {
            $this->ros->comm('/ip/hotspot/user/set', ['.id' => $id, 'disabled' => $disabled]);
            $this->disconnectRouter();
        }
        return back()->with('ok', $disabled === 'yes' ? 'User dinonaktifkan.' : 'User diaktifkan.');
    }

    public function reset(Request $request)
    {
        $id = (string) $request->input('id');
        $this->bootRouter();
        if ($this->connected) {
            $rows = $this->ros->comm('/ip/hotspot/user/print', ['?.id' => $id]);
            $name = $rows[0]['name'] ?? null;
            $this->ros->comm('/ip/hotspot/user/set', ['.id' => $id, 'limit-uptime' => '0', 'comment' => '']);
            $this->ros->comm('/ip/hotspot/user/reset-counters', ['.id' => $id]);
            if ($name) {
                $schId = $this->findId('/system/scheduler/print', 'name', $name);
                if ($schId) {
                    $this->ros->comm('/system/scheduler/remove', ['.id' => $schId]);
                }
            }
            $this->disconnectRouter();
        }
        return back()->with('ok', 'User direset.');
    }

    public function destroy(Request $request)
    {
        $id = (string) $request->input('id');
        $this->bootRouter();
        if ($this->connected) {
            $rows = $this->ros->comm('/ip/hotspot/user/print', ['?.id' => $id]);
            $name = $rows[0]['name'] ?? null;
            // Clean up associated recording script + expiry scheduler (named after the user).
            if ($name) {
                $scriptId = $this->findId('/system/script/print', 'name', $name);
                if ($scriptId) {
                    $this->ros->comm('/system/script/remove', ['.id' => $scriptId]);
                }
                $schId = $this->findId('/system/scheduler/print', 'name', $name);
                if ($schId) {
                    $this->ros->comm('/system/scheduler/remove', ['.id' => $schId]);
                }
            }
            $this->ros->comm('/ip/hotspot/user/remove', ['.id' => $id]);
            $this->disconnectRouter();
        }
        return redirect()->route('hotspot.users.index')->with('ok', 'User dihapus.');
    }

    /** POST /hotspot/users/remove-by-comment — bulk remove all users sharing a comment string. */
    public function destroyByComment(Request $request)
    {
        $comment = (string) $request->input('comment', '');
        if ($comment === '') {
            return back()->with('err', 'Komentar tidak boleh kosong.');
        }
        $this->bootRouter();
        if (! $this->connected) {
            return back()->with('err', 'Router tidak terhubung.');
        }
        $users = $this->ros->comm('/ip/hotspot/user/print', ['?comment' => $comment]);
        $count = 0;
        foreach ($users as $u) {
            if (empty($u['.id'])) {
                continue;
            }
            // Clean up script + scheduler named after the user.
            $name = $u['name'] ?? null;
            if ($name) {
                $sid = $this->findId('/system/script/print', 'name', $name);
                if ($sid) {
                    $this->ros->comm('/system/script/remove', ['.id' => $sid]);
                }
                $schid = $this->findId('/system/scheduler/print', 'name', $name);
                if ($schid) {
                    $this->ros->comm('/system/scheduler/remove', ['.id' => $schid]);
                }
            }
            $this->ros->comm('/ip/hotspot/user/remove', ['.id' => $u['.id']]);
            $count++;
        }
        $this->disconnectRouter();
        return back()->with('ok', "{$count} user dengan komentar \"{$comment}\" dihapus.");
    }

    /** POST /hotspot/users/remove-expired — remove all users whose limit-uptime is "1s" (Mikhmon expired marker). */
    public function destroyExpired(Request $request)
    {
        $this->bootRouter();
        if (! $this->connected) {
            return back()->with('err', 'Router tidak terhubung.');
        }
        $users = $this->ros->comm('/ip/hotspot/user/print');
        $count = 0;
        foreach ($users as $u) {
            if (($u['limit-uptime'] ?? '') !== '1s') {
                continue;
            }
            if (empty($u['.id'])) {
                continue;
            }
            $name = $u['name'] ?? null;
            if ($name) {
                $sid = $this->findId('/system/script/print', 'name', $name);
                if ($sid) {
                    $this->ros->comm('/system/script/remove', ['.id' => $sid]);
                }
                $schid = $this->findId('/system/scheduler/print', 'name', $name);
                if ($schid) {
                    $this->ros->comm('/system/scheduler/remove', ['.id' => $schid]);
                }
            }
            $this->ros->comm('/ip/hotspot/user/remove', ['.id' => $u['.id']]);
            $count++;
        }
        $this->disconnectRouter();
        return back()->with('ok', "{$count} user kadaluarsa dihapus.");
    }

    /** GET /hotspot/users/export — download user list as CSV (?format=csv) or MikroTik script (?format=script). */
    public function export(Request $request)
    {
        $format = $request->query('format', 'csv');
        $this->bootRouter();
        $users = [];
        if ($this->connected) {
            $profile = $request->query('profile');
            $args = ($profile && $profile !== 'all') ? ['?profile' => $profile] : [];
            $users = $this->ros->comm('/ip/hotspot/user/print', $args);
            $this->disconnectRouter();
        }

        $router = $this->activeRouter?->session_name ?? 'router';

        if ($format === 'script') {
            return $this->exportScript($users, $router);
        }

        $filename = 'hotspot-users-' . $router . '-' . date('Ymd') . '.csv';
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($users) {
            $f = fopen('php://output', 'w');
            fputcsv($f, ['Name', 'Password', 'Profile', 'Server', 'Uptime', 'Limit-Uptime', 'Comment', 'Disabled']);
            foreach ($users as $u) {
                fputcsv($f, [
                    $u['name'] ?? '',
                    $u['password'] ?? '',
                    $u['profile'] ?? '',
                    $u['server'] ?? '',
                    $u['uptime'] ?? '',
                    $u['limit-uptime'] ?? '',
                    $u['comment'] ?? '',
                    $u['disabled'] ?? '',
                ]);
            }
            fclose($f);
        };

        return response()->stream($callback, 200, $headers);
    }

    /** Build a MikroTik .rsc import script (matches legacy exportusers.php script format). */
    private function exportScript(array $users, string $router)
    {
        $filename = 'hotspot-users-' . $router . '-' . date('Ymd') . '.rsc';
        $headers = [
            'Content-Type'        => 'text/plain',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($users) {
            $out = fopen('php://output', 'w');
            fwrite($out, "/ip hotspot user\n");
            foreach ($users as $u) {
                $line = 'add name="' . ($u['name'] ?? '') . '"';
                if (! empty($u['password']))          $line .= ' password="' . $u['password'] . '"';
                if (! empty($u['profile']))           $line .= ' profile="' . $u['profile'] . '"';
                if (! empty($u['server']) && $u['server'] !== 'all') $line .= ' server="' . $u['server'] . '"';
                if (! empty($u['limit-uptime']) && $u['limit-uptime'] !== '0') $line .= ' limit-uptime="' . $u['limit-uptime'] . '"';
                if (! empty($u['limit-bytes-total']) && $u['limit-bytes-total'] !== '0') $line .= ' limit-bytes-total="' . $u['limit-bytes-total'] . '"';
                if (! empty($u['comment']))           $line .= ' comment="' . $u['comment'] . '"';
                fwrite($out, $line . "\n");
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ---- helpers ----------------------------------------------------------

    private function validateUser(Request $request, bool $creating): array
    {
        return $request->validate([
            'name'      => 'required|string|max:100',
            'password'  => ($creating ? 'nullable' : 'nullable') . '|string|max:100',
            'profile'   => 'required|string|max:100',
            'server'    => 'nullable|string|max:100',
            'timelimit' => 'nullable|string|max:20',  // e.g. 7d, 24h, 0
            'datalimit' => 'nullable|numeric',         // numeric value
            'mbgb'      => 'nullable|in:1048576,1073741824',
            'comment'   => 'nullable|string|max:150',
        ]);
    }

    /** limit-uptime: pass through (e.g. "7d"), default "0" (unlimited). */
    private function timeLimit(array $data): string
    {
        $t = trim($data['timelimit'] ?? '');
        return $t === '' ? '0' : $t;
    }

    /** limit-bytes-total = datalimit * (MB|GB multiplier), else "0". */
    private function dataLimit(array $data): string
    {
        $val = $data['datalimit'] ?? null;
        $mult = $data['mbgb'] ?? null;
        if (blank($val) || blank($mult) || (float) $val <= 0) {
            return '0';
        }
        return (string) ((int) round((float) $val * (int) $mult));
    }

    /** Comment = mode prefix ("vc-" voucher / "up-" user-pass) + comment. */
    private function buildComment(string $name, string $password, string $comment): string
    {
        $mode = ($name === $password) ? 'vc-' : 'up-';
        return $mode . $comment;
    }

    /** Profiles + hotspot servers for form dropdowns. */
    private function lookups(): array
    {
        if (! $this->connected) {
            return [[], []];
        }
        $profiles = $this->ros->comm('/ip/hotspot/user/profile/print');
        $servers  = $this->ros->comm('/ip/hotspot/print');
        return [$profiles, $servers];
    }
}
