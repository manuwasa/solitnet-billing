<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConnectsToRouter;

class DhcpController extends Controller
{
    use ConnectsToRouter;

    public function index()
    {
        $this->bootRouter();
        $leases = [];
        if ($this->connected) {
            $leases = $this->ros->comm('/ip/dhcp-server/lease/print');
            $this->disconnectRouter();
        }
        return view('system.dhcp.index', [
            'leases' => $leases, 'connected' => $this->connected, 'router' => $this->activeRouter,
        ]);
    }
}
