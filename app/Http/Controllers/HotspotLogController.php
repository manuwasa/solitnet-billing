<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConnectsToRouter;
use Illuminate\Http\Request;

class HotspotLogController extends Controller
{
    use ConnectsToRouter;

    public function index(Request $request)
    {
        $this->bootRouter();
        $logs = [];
        if ($this->connected) {
            $logs = $this->ros->comm('/log/print', [
                '?topics' => 'hotspot',
                '?~topics' => '!debug',
            ]);
            // Fallback: get recent logs without topic filter if router returns empty
            if (empty($logs)) {
                $logs = $this->ros->comm('/log/print');
            }
            $this->disconnectRouter();
        }

        // Most recent first
        $logs = array_reverse($logs);

        return view('hotspot.log', [
            'logs'      => $logs,
            'connected' => $this->connected,
            'router'    => $this->activeRouter,
        ]);
    }
}
