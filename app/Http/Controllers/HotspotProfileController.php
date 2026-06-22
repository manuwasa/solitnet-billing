<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConnectsToRouter;
use App\Services\HotspotProfileScript;
use Illuminate\Http\Request;

/**
 * Hotspot user profiles, including the verbatim-ported on-login expiry script
 * and "monitor" scheduler (see App\Services\HotspotProfileScript).
 */
class HotspotProfileController extends Controller
{
    use ConnectsToRouter;

    private const EXPMODES = ['0', 'rem', 'ntf', 'remc', 'ntfc'];

    public function index()
    {
        $this->bootRouter();
        $profiles = [];
        if ($this->connected) {
            $profiles = $this->ros->comm('/ip/hotspot/user/profile/print');
            $this->disconnectRouter();
        }

        return view('hotspot.profiles.index', [
            'profiles' => $profiles, 'connected' => $this->connected, 'router' => $this->activeRouter,
        ]);
    }

    public function create()
    {
        $this->bootRouter();
        [$pools, $queues] = $this->lookups();
        $this->disconnectRouter();

        return view('hotspot.profiles.form', [
            'profile' => null, 'parsed' => null, 'pools' => $pools, 'queues' => $queues,
            'connected' => $this->connected, 'router' => $this->activeRouter,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateProfile($request);
        $this->bootRouter();
        if (! $this->connected) {
            return back()->withInput()->with('err', 'Router tidak terhubung.');
        }

        $name = preg_replace('/\s+/', '-', trim($data['name']));
        $price = $data['price'] === null || $data['price'] === '' ? '0' : $data['price'];
        $sprice = $data['sprice'] === null || $data['sprice'] === '' ? '0' : $data['sprice'];
        $getlock = $data['lockunlock'];

        $built = HotspotProfileScript::build($name, $data['expmode'], $price, $sprice, $data['validity'] ?? '', $getlock);

        $this->ros->comm('/ip/hotspot/user/profile/add', [
            'name' => $name,
            'address-pool' => $data['ppool'] ?? 'none',
            'rate-limit' => $data['ratelimit'] ?? '',
            'shared-users' => $data['sharedusers'] ?? '1',
            'status-autorefresh' => '1m',
            'on-login' => $built['on_login'],
            'parent-queue' => $data['parent'] ?? 'none',
        ]);

        // Create the expiry monitor scheduler unless mode is None.
        if ($data['expmode'] !== '0') {
            $this->ros->comm('/system/scheduler/add', [
                'name' => $name,
                'start-time' => HotspotProfileScript::randStartTime(),
                'interval' => HotspotProfileScript::randInterval(),
                'on-event' => $built['bgservice'],
                'disabled' => 'no',
                'comment' => "Monitor Profile {$name}",
            ]);
        }

        $this->disconnectRouter();

        return redirect()->route('hotspot.profiles.index')->with('ok', "Profile {$name} ditambahkan.");
    }

    public function edit(Request $request)
    {
        $id = (string) $request->query('id');
        $this->bootRouter();
        abort_unless($this->connected, 503, 'Router tidak terhubung.');

        $rows = $this->ros->comm('/ip/hotspot/user/profile/print', ['?.id' => $id]);
        $profile = $rows[0] ?? null;
        abort_if(! $profile, 404);

        $parsed = HotspotProfileScript::parse($profile['on-login'] ?? '');
        // Resolve the monitor scheduler id (named after the profile) for the form.
        $parsed['monid'] = $this->findId('/system/scheduler/print', 'name', $profile['name'] ?? '');

        [$pools, $queues] = $this->lookups();
        $this->disconnectRouter();

        return view('hotspot.profiles.form', [
            'profile' => $profile, 'parsed' => $parsed, 'pools' => $pools, 'queues' => $queues,
            'connected' => true, 'router' => $this->activeRouter,
        ]);
    }

    public function update(Request $request)
    {
        $data = $this->validateProfile($request);
        $id = (string) $request->input('id');
        $monid = (string) $request->input('monid');
        $this->bootRouter();
        if (! $this->connected) {
            return back()->withInput()->with('err', 'Router tidak terhubung.');
        }

        $name = preg_replace('/\s+/', '-', trim($data['name']));
        $price = $data['price'] === null || $data['price'] === '' ? '0' : $data['price'];
        $sprice = $data['sprice'] === null || $data['sprice'] === '' ? '0' : $data['sprice'];
        $getlock = $data['lockunlock'];

        $built = HotspotProfileScript::build($name, $data['expmode'], $price, $sprice, $data['validity'] ?? '', $getlock);

        $this->ros->comm('/ip/hotspot/user/profile/set', [
            '.id' => $id,
            'name' => $name,
            'address-pool' => $data['ppool'] ?? 'none',
            'rate-limit' => $data['ratelimit'] ?? '',
            'shared-users' => $data['sharedusers'] ?? '1',
            'status-autorefresh' => '1m',
            'on-login' => $built['on_login'],
            'parent-queue' => $data['parent'] ?? 'none',
        ]);

        if ($data['expmode'] !== '0') {
            if (blank($monid)) {
                $this->ros->comm('/system/scheduler/add', [
                    'name' => $name, 'start-time' => HotspotProfileScript::randStartTime(),
                    'interval' => HotspotProfileScript::randInterval(), 'on-event' => $built['bgservice'],
                    'disabled' => 'no', 'comment' => "Monitor Profile {$name}",
                ]);
            } else {
                $this->ros->comm('/system/scheduler/set', [
                    '.id' => $monid, 'name' => $name, 'start-time' => HotspotProfileScript::randStartTime(),
                    'interval' => HotspotProfileScript::randInterval(), 'on-event' => $built['bgservice'],
                    'disabled' => 'no', 'comment' => "Monitor Profile {$name}",
                ]);
            }
        } elseif (! blank($monid)) {
            $this->ros->comm('/system/scheduler/remove', ['.id' => $monid]);
        }

        $this->disconnectRouter();

        return redirect()->route('hotspot.profiles.index')->with('ok', "Profile {$name} diperbarui.");
    }

    public function destroy(Request $request)
    {
        $id = (string) $request->input('id');
        $this->bootRouter();
        if ($this->connected) {
            $rows = $this->ros->comm('/ip/hotspot/user/profile/print', ['?.id' => $id]);
            $name = $rows[0]['name'] ?? null;
            if ($name) {
                $schId = $this->findId('/system/scheduler/print', 'name', $name);
                if ($schId) {
                    $this->ros->comm('/system/scheduler/remove', ['.id' => $schId]);
                }
            }
            $this->ros->comm('/ip/hotspot/user/profile/remove', ['.id' => $id]);
            $this->disconnectRouter();
        }

        return redirect()->route('hotspot.profiles.index')->with('ok', 'Profile dihapus.');
    }

    private function validateProfile(Request $request): array
    {
        // name/validity/price/sprice are interpolated into RouterOS script source
        // (HotspotProfileScript::build). Constrain their charset so script
        // metacharacters (" $ [ ] \ ; { } newlines) can't break out and inject commands.
        return $request->validate([
            'name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9 ._\-()\/]+$/'],
            'sharedusers' => 'nullable|string|max:10',
            'ratelimit' => 'nullable|string|max:100',
            'expmode' => 'required|in:'.implode(',', self::EXPMODES),
            'validity' => ['nullable', 'string', 'max:20', 'regex:/^[0-9smhdwSMHDW: ]*$/'],
            'price' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]*$/'],
            'sprice' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]*$/'],
            'ppool' => 'nullable|string|max:100',
            'parent' => 'nullable|string|max:100',
            'lockunlock' => 'required|in:Enable,Disable',
        ]);
    }

    /** Address pools + non-dynamic simple queues for the form dropdowns. */
    private function lookups(): array
    {
        if (! $this->connected) {
            return [[], []];
        }
        $pools = $this->ros->comm('/ip/pool/print');
        $queues = $this->ros->comm('/queue/simple/print', ['?dynamic' => 'false']);

        return [$pools, $queues];
    }
}
