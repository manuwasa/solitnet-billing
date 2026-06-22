<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConnectsToRouter;
use Illuminate\Http\Request;

class SchedulerController extends Controller
{
    use ConnectsToRouter;

    public function index()
    {
        $this->bootRouter();
        $schedulers = [];
        if ($this->connected) {
            $schedulers = $this->ros->comm('/system/scheduler/print');
            $this->disconnectRouter();
        }
        return view('system.scheduler.index', [
            'schedulers' => $schedulers, 'connected' => $this->connected, 'router' => $this->activeRouter,
        ]);
    }

    public function toggle(Request $request)
    {
        $id = (string) $request->input('id');
        $disabled = $request->input('disabled') === 'yes' ? 'yes' : 'no';
        $this->bootRouter();
        if ($this->connected) {
            $this->ros->comm('/system/scheduler/set', ['.id' => $id, 'disabled' => $disabled]);
            $this->disconnectRouter();
        }
        return back()->with('ok', 'Scheduler diperbarui.');
    }

    public function destroy(Request $request)
    {
        $id = (string) $request->input('id');
        $this->bootRouter();
        if ($this->connected) {
            $this->ros->comm('/system/scheduler/remove', ['.id' => $id]);
            $this->disconnectRouter();
        }
        return back()->with('ok', 'Scheduler dihapus.');
    }
}
