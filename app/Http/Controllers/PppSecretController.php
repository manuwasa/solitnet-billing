<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConnectsToRouter;
use Illuminate\Http\Request;

class PppSecretController extends Controller
{
    use ConnectsToRouter;

    private const SERVICES = ['any', 'async', 'l2tp', 'ovpn', 'pppoe', 'pptp', 'sstp'];

    public function index(Request $request)
    {
        $this->bootRouter();
        $secrets = $profiles = [];
        if ($this->connected) {
            $filter = $request->query('profile');
            $args = ($filter && $filter !== 'all') ? ['?profile' => $filter] : [];
            $secrets = $this->ros->comm('/ppp/secret/print', $args);
            $profiles = $this->ros->comm('/ppp/profile/print');
            $this->disconnectRouter();
        }

        return view('ppp.secrets.index', [
            'secrets' => $secrets,
            'profiles' => $profiles,
            'filter' => $request->query('profile', 'all'),
            'connected' => $this->connected,
            'router' => $this->activeRouter,
        ]);
    }

    public function create()
    {
        $this->bootRouter();
        $profiles = $this->connected ? $this->ros->comm('/ppp/profile/print') : [];
        $this->disconnectRouter();

        return view('ppp.secrets.form', [
            'secret' => null, 'profiles' => $profiles, 'services' => self::SERVICES,
            'connected' => $this->connected, 'router' => $this->activeRouter,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateSecret($request, isCreate: true);

        $this->bootRouter();
        if (! $this->connected) {
            return back()->withInput()->with('err', 'Router tidak terhubung.');
        }

        $name = preg_replace('/\s+/', '-', trim($data['name']));

        $this->ros->comm('/ppp/secret/add', [
            'name' => $name,
            'password' => $data['password'],
            'service' => $data['service'],
            'caller-id' => $data['callerid'] ?? '',
            'profile' => $data['profile'],
        ]);

        // Expiry scheduler: disables the secret + itself when the interval elapses.
        $onEvent = '/ppp secret set disabled=yes [/ppp secret find name='.$name."] \r /system scheduler disable [find name=".$name.']';
        $this->ros->comm('/system/scheduler/add', [
            'name' => $name,
            'start-date' => date('M/d/Y'),
            'start-time' => date('H:i:s'),
            'interval' => $data['interval'],
            'on-event' => $onEvent,
        ]);

        $this->disconnectRouter();

        return redirect()->route('ppp.secrets.index')->with('ok', "Secret {$name} ditambahkan.");
    }

    public function edit(Request $request)
    {
        $id = (string) $request->query('id');
        $this->bootRouter();
        abort_unless($this->connected, 503, 'Router tidak terhubung.');

        $rows = $this->ros->comm('/ppp/secret/print', ['?.id' => $id]);
        $secret = $rows[0] ?? null;
        abort_if(! $secret, 404);

        $profiles = $this->ros->comm('/ppp/profile/print');
        // Current scheduler interval (if any) for this secret name.
        $sch = $this->ros->comm('/system/scheduler/print', ['?name' => $secret['name']]);
        $secret['_interval'] = $sch[0]['interval'] ?? '';

        $this->disconnectRouter();

        return view('ppp.secrets.form', [
            'secret' => $secret, 'profiles' => $profiles, 'services' => self::SERVICES,
            'connected' => true, 'router' => $this->activeRouter,
        ]);
    }

    public function update(Request $request)
    {
        $data = $this->validateSecret($request, isCreate: false);
        $id = $data['id'];

        $this->bootRouter();
        if (! $this->connected) {
            return back()->withInput()->with('err', 'Router tidak terhubung.');
        }

        $name = preg_replace('/\s+/', '-', trim($data['name']));
        $set = [
            '.id' => $id,
            'name' => $name,
            'service' => $data['service'],
            'caller-id' => $data['callerid'] ?? '',
            'profile' => $data['profile'],
        ];
        if (! blank($data['password'])) {
            $set['password'] = $data['password'];
        }
        $this->ros->comm('/ppp/secret/set', $set);

        // Update scheduler interval if a scheduler exists for this name.
        if (! blank($data['interval'])) {
            $schId = $this->findId('/system/scheduler/print', 'name', $name);
            if ($schId) {
                $this->ros->comm('/system/scheduler/set', ['.id' => $schId, 'interval' => $data['interval']]);
            }
        }

        $this->disconnectRouter();

        return redirect()->route('ppp.secrets.index')->with('ok', "Secret {$name} diperbarui.");
    }

    /**
     * Shared create/update validation. `name` is charset-restricted because it is
     * interpolated into a RouterOS scheduler on-event script (`find name=<name>`),
     * so script metacharacters (" [ ] \ ; $ newlines) must never reach it.
     */
    private function validateSecret(Request $request, bool $isCreate): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9 ._@+-]+$/'],
            'password' => $isCreate ? 'required|string|max:100' : 'nullable|string|max:100',
            'service' => 'required|in:'.implode(',', self::SERVICES),
            'callerid' => 'nullable|string|max:100',
            'profile' => 'required|string|max:100',
            'interval' => $isCreate ? 'required|string|max:20' : 'nullable|string|max:20',
        ];
        if (! $isCreate) {
            $rules['id'] = 'required|string';
        }

        return $request->validate($rules);
    }

    public function toggle(Request $request)
    {
        $id = (string) $request->input('id');
        $disabled = $request->input('disabled') === 'yes' ? 'yes' : 'no';
        $this->bootRouter();
        if ($this->connected) {
            $this->ros->comm('/ppp/secret/set', ['.id' => $id, 'disabled' => $disabled]);
            $this->disconnectRouter();
        }

        return back()->with('ok', $disabled === 'yes' ? 'Secret dinonaktifkan.' : 'Secret diaktifkan.');
    }

    public function destroy(Request $request)
    {
        $id = (string) $request->input('id');
        $this->bootRouter();
        if ($this->connected) {
            // Resolve name first so we can also remove its scheduler.
            $rows = $this->ros->comm('/ppp/secret/print', ['?.id' => $id]);
            $name = $rows[0]['name'] ?? null;
            $this->ros->comm('/ppp/secret/remove', ['.id' => $id]);
            if ($name) {
                $schId = $this->findId('/system/scheduler/print', 'name', $name);
                if ($schId) {
                    $this->ros->comm('/system/scheduler/remove', ['.id' => $schId]);
                }
            }
            $this->disconnectRouter();
        }

        return redirect()->route('ppp.secrets.index')->with('ok', 'Secret dihapus.');
    }
}
