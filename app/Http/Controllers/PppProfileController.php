<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConnectsToRouter;
use Illuminate\Http\Request;

class PppProfileController extends Controller
{
    use ConnectsToRouter;

    public function index()
    {
        $this->bootRouter();
        $profiles = [];
        if ($this->connected) {
            $profiles = $this->ros->comm('/ppp/profile/print');
            $this->disconnectRouter();
        }
        return view('ppp.profiles.index', [
            'profiles' => $profiles, 'connected' => $this->connected, 'router' => $this->activeRouter,
        ]);
    }

    public function create()
    {
        $this->bootRouter();
        [$pools, $bridges] = $this->lookups();
        $this->disconnectRouter();
        return view('ppp.profiles.form', [
            'profile' => null, 'pools' => $pools, 'bridges' => $bridges,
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
        $this->ros->comm('/ppp/profile/add', $this->buildParams($data));
        $this->disconnectRouter();
        return redirect()->route('ppp.profiles.index')->with('ok', 'Profile ditambahkan.');
    }

    public function edit(Request $request)
    {
        $id = (string) $request->query('id');
        $this->bootRouter();
        abort_unless($this->connected, 503, 'Router tidak terhubung.');
        $rows = $this->ros->comm('/ppp/profile/print', ['?.id' => $id]);
        $profile = $rows[0] ?? null;
        abort_if(! $profile, 404);
        [$pools, $bridges] = $this->lookups();
        $this->disconnectRouter();
        return view('ppp.profiles.form', [
            'profile' => $profile, 'pools' => $pools, 'bridges' => $bridges,
            'connected' => true, 'router' => $this->activeRouter,
        ]);
    }

    public function update(Request $request)
    {
        $id = (string) $request->input('id');
        $data = $this->validateProfile($request);
        $this->bootRouter();
        if (! $this->connected) {
            return back()->withInput()->with('err', 'Router tidak terhubung.');
        }
        $this->ros->comm('/ppp/profile/set', ['.id' => $id] + $this->buildParams($data));
        $this->disconnectRouter();
        return redirect()->route('ppp.profiles.index')->with('ok', 'Profile diperbarui.');
    }

    public function destroy(Request $request)
    {
        $id = (string) $request->input('id');
        $this->bootRouter();
        if ($this->connected) {
            $this->ros->comm('/ppp/profile/remove', ['.id' => $id]);
            $this->disconnectRouter();
        }
        return redirect()->route('ppp.profiles.index')->with('ok', 'Profile dihapus.');
    }

    private function validateProfile(Request $request): array
    {
        return $request->validate([
            'name'          => 'required|string|max:100',
            'local_address' => 'nullable|string|max:100',
            'remote_address' => 'nullable|string|max:100',
            'bridge'        => 'nullable|string|max:100',
            'rate_limit'    => 'nullable|string|max:100',
            'dns_server'    => 'nullable|string|max:100',
        ]);
    }

    /** Map validated form data to exact RouterOS /ppp/profile parameter keys. */
    private function buildParams(array $data): array
    {
        $name = preg_replace('/\s+/', '-', trim($data['name']));
        $params = ['name' => $name];
        if (! blank($data['local_address']))  $params['local-address']  = $data['local_address'];
        if (! blank($data['remote_address'])) $params['remote-address'] = $data['remote_address'];
        if (! blank($data['bridge']))         $params['bridge']         = $data['bridge'];
        if (! blank($data['rate_limit']))     $params['rate-limit']     = $data['rate_limit'];
        if (! blank($data['dns_server']))     $params['dns-server']     = $data['dns_server'];
        return $params;
    }

    /** Address pools + bridges for the form dropdowns. */
    private function lookups(): array
    {
        if (! $this->connected) {
            return [[], []];
        }
        $pools   = $this->ros->comm('/ip/pool/print');
        $bridges = $this->ros->comm('/interface/bridge/print');
        return [$pools, $bridges];
    }
}
