<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConnectsToRouter;
use Illuminate\Http\Request;

class HotspotBindingController extends Controller
{
    use ConnectsToRouter;

    public function index()
    {
        $this->bootRouter();
        $bindings = [];
        if ($this->connected) {
            $bindings = $this->ros->comm('/ip/hotspot/ip-binding/print');
            $this->disconnectRouter();
        }
        return view('hotspot.bindings.index', [
            'bindings' => $bindings, 'connected' => $this->connected, 'router' => $this->activeRouter,
        ]);
    }

    public function toggle(Request $request)
    {
        $id = (string) $request->input('id');
        $disabled = $request->input('disabled') === 'yes' ? 'yes' : 'no';
        $this->bootRouter();
        if ($this->connected) {
            $this->ros->comm('/ip/hotspot/ip-binding/set', ['.id' => $id, 'disabled' => $disabled]);
            $this->disconnectRouter();
        }
        return back()->with('ok', 'Status binding diperbarui.');
    }

    /**
     * Remove a binding and cascade-clean its queue, scheduler, ARP and DHCP lease
     * (matched by MAC / IP), mirroring legacy process/pipbinding.php.
     */
    public function destroy(Request $request)
    {
        $id = (string) $request->input('id');
        $this->bootRouter();
        if ($this->connected) {
            $rows = $this->ros->comm('/ip/hotspot/ip-binding/print', ['?.id' => $id]);
            $mac = $rows[0]['mac-address'] ?? null;
            $addr = $rows[0]['address'] ?? null;

            $this->ros->comm('/ip/hotspot/ip-binding/remove', ['.id' => $id]);

            if ($mac) {
                if ($qId = $this->findId('/queue/simple/print', 'name', $mac)) {
                    $this->ros->comm('/queue/simple/remove', ['.id' => $qId]);
                }
                if ($sId = $this->findId('/system/scheduler/print', 'name', $mac)) {
                    $this->ros->comm('/system/scheduler/remove', ['.id' => $sId]);
                }
            }
            if ($addr) {
                if ($aId = $this->findId('/ip/arp/print', 'address', $addr)) {
                    $this->ros->comm('/ip/arp/remove', ['.id' => $aId]);
                }
                if ($lId = $this->findId('/ip/dhcp-server/lease/print', 'address', $addr)) {
                    $this->ros->comm('/ip/dhcp-server/lease/remove', ['.id' => $lId]);
                }
            }
            $this->disconnectRouter();
        }
        return back()->with('ok', 'IP binding dihapus.');
    }
}
