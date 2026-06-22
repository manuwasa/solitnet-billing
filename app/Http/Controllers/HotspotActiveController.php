<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConnectsToRouter;
use Illuminate\Http\Request;

class HotspotActiveController extends Controller
{
    use ConnectsToRouter;

    public function index(Request $request)
    {
        $this->bootRouter();
        $active = [];
        if ($this->connected) {
            $server = $request->query('server');
            $args = $server ? ['?server' => $server] : [];
            $active = $this->ros->comm('/ip/hotspot/active/print', $args);
            $this->disconnectRouter();
        }
        return view('hotspot.active.index', [
            'active' => $active, 'connected' => $this->connected, 'router' => $this->activeRouter,
        ]);
    }

    public function destroy(Request $request)
    {
        $id = (string) $request->input('id');
        $this->bootRouter();
        if ($this->connected) {
            // Resolve the user so we can also clear its cookie (legacy behaviour).
            $rows = $this->ros->comm('/ip/hotspot/active/print', ['?.id' => $id]);
            $user = $rows[0]['user'] ?? null;
            if ($user) {
                $cookieId = $this->findId('/ip/hotspot/cookie/print', 'user', $user);
                if ($cookieId) {
                    $this->ros->comm('/ip/hotspot/cookie/remove', ['.id' => $cookieId]);
                }
            }
            $this->ros->comm('/ip/hotspot/active/remove', ['.id' => $id]);
            $this->disconnectRouter();
        }
        return back()->with('ok', 'Sesi diputus.');
    }
}
