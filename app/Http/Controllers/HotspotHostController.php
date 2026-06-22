<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConnectsToRouter;
use Illuminate\Http\Request;

class HotspotHostController extends Controller
{
    use ConnectsToRouter;

    public function index(Request $request)
    {
        $this->bootRouter();
        $hosts = [];
        if ($this->connected) {
            $view = $request->query('view'); // all|authorized|bypassed
            $args = [];
            if ($view === 'authorized') $args = ['?authorized' => 'yes'];
            if ($view === 'bypassed')   $args = ['?bypassed' => 'yes'];
            $hosts = $this->ros->comm('/ip/hotspot/host/print', $args);
            $this->disconnectRouter();
        }
        return view('hotspot.hosts.index', [
            'hosts' => $hosts, 'view' => $request->query('view', 'all'),
            'connected' => $this->connected, 'router' => $this->activeRouter,
        ]);
    }

    public function destroy(Request $request)
    {
        $id = (string) $request->input('id');
        $this->bootRouter();
        if ($this->connected) {
            $this->ros->comm('/ip/hotspot/host/remove', ['.id' => $id]);
            $this->disconnectRouter();
        }
        return back()->with('ok', 'Host dihapus.');
    }
}
