<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConnectsToRouter;
use Illuminate\Http\Request;

/** Real-time interface traffic monitor. */
class TrafficController extends Controller
{
    use ConnectsToRouter;

    public function index()
    {
        $this->bootRouter();
        $interfaces = [];
        if ($this->connected) {
            $interfaces = $this->ros->comm('/interface/print');
            $this->disconnectRouter();
        }
        return view('system.traffic', [
            'interfaces' => $interfaces,
            'connected'  => $this->connected,
            'router'     => $this->activeRouter,
        ]);
    }

    /**
     * AJAX polling endpoint — returns one sample of Rx/Tx bytes for a given interface.
     * RouterOS /interface/monitor-traffic is a streaming command; we take 1 sample.
     */
    public function sample(Request $request)
    {
        $iface = (string) $request->query('interface', 'ether1');

        $this->bootRouter();
        $data = ['rx' => 0, 'tx' => 0, 'iface' => $iface];

        if ($this->connected) {
            $rows = $this->ros->comm('/interface/monitor-traffic', [
                'interface' => $iface,
                'once'      => '',
            ]);
            if (isset($rows[0])) {
                $data['rx'] = (int) ($rows[0]['rx-bits-per-second'] ?? 0);
                $data['tx'] = (int) ($rows[0]['tx-bits-per-second'] ?? 0);
            }
            $this->disconnectRouter();
        }

        return response()->json($data);
    }
}
