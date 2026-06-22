<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConnectsToRouter;
use Illuminate\Http\Request;

class PppActiveController extends Controller
{
    use ConnectsToRouter;

    public function index()
    {
        $this->bootRouter();
        $active = [];
        if ($this->connected) {
            $active = $this->ros->comm('/ppp/active/print');
            $this->disconnectRouter();
        }
        return view('ppp.active.index', [
            'active' => $active, 'connected' => $this->connected, 'router' => $this->activeRouter,
        ]);
    }

    public function destroy(Request $request)
    {
        $id = (string) $request->input('id');
        $this->bootRouter();
        if ($this->connected) {
            $this->ros->comm('/ppp/active/remove', ['.id' => $id]);
            $this->disconnectRouter();
        }
        return redirect()->route('ppp.active.index')->with('ok', 'Koneksi diputus.');
    }
}
