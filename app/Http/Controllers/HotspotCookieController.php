<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConnectsToRouter;
use Illuminate\Http\Request;

class HotspotCookieController extends Controller
{
    use ConnectsToRouter;

    public function index()
    {
        $this->bootRouter();
        $cookies = [];
        if ($this->connected) {
            $cookies = $this->ros->comm('/ip/hotspot/cookie/print');
            $this->disconnectRouter();
        }
        return view('hotspot.cookies.index', [
            'cookies' => $cookies, 'connected' => $this->connected, 'router' => $this->activeRouter,
        ]);
    }

    public function destroy(Request $request)
    {
        $id = (string) $request->input('id');
        $this->bootRouter();
        if ($this->connected) {
            $this->ros->comm('/ip/hotspot/cookie/remove', ['.id' => $id]);
            $this->disconnectRouter();
        }
        return back()->with('ok', 'Cookie dihapus.');
    }
}
