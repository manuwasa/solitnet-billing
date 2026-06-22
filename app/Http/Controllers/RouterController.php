<?php

namespace App\Http\Controllers;

use App\Models\Router;
use App\Services\RouterContext;
use App\Services\RouterOsService;
use App\Support\Feature;
use Illuminate\Http\Request;

class RouterController extends Controller
{
    public function index()
    {
        $routers = Router::orderBy('session_name')->get();
        return view('routers.index', compact('routers'));
    }

    public function create()
    {
        if (! Feature::canAddRouter()) {
            return redirect()->route('routers.index')->with('err', $this->limitMessage());
        }
        return view('routers.form', ['router' => new Router(['port' => 8728, 'currency' => 'Rp', 'auto_reload' => 10])]);
    }

    public function store(Request $request)
    {
        if (! Feature::canAddRouter()) {
            return redirect()->route('routers.index')->with('err', $this->limitMessage());
        }
        $data = $this->validateRouter($request);
        Router::create($data);
        return redirect()->route('routers.index')->with('ok', 'Router ditambahkan.');
    }

    private function limitMessage(): string
    {
        $limit = Feature::routerLimit();
        return "Batas paket: maksimal {$limit} router. Upgrade paket untuk menambah lebih banyak.";
    }

    public function edit(Router $router)
    {
        return view('routers.form', compact('router'));
    }

    public function update(Request $request, Router $router)
    {
        $data = $this->validateRouter($request, $router);
        // Keep existing password if left blank on edit.
        if (blank($data['api_password'] ?? null)) {
            unset($data['api_password']);
        }
        $router->update($data);
        return redirect()->route('routers.index')->with('ok', 'Router diperbarui.');
    }

    public function destroy(Router $router)
    {
        $router->delete();
        return redirect()->route('routers.index')->with('ok', 'Router dihapus.');
    }

    /** Switch the active router (session picker). */
    public function select(Router $router)
    {
        RouterContext::setActive($router->id);
        return back()->with('ok', "Router aktif: {$router->session_name}");
    }

    /** POST /routers/{router}/reboot — send /system/reboot to a specific router. */
    public function reboot(Router $router, RouterOsService $ros)
    {
        if (! $ros->connectRouter($router)) {
            return back()->with('err', "Router {$router->session_name} tidak dapat dihubungi.");
        }
        $ros->comm('/system/reboot');
        $ros->disconnect();
        return back()->with('ok', "Perintah reboot dikirim ke {$router->session_name}.");
    }

    /** POST /routers/{router}/shutdown — send /system/shutdown to a specific router. */
    public function shutdown(Router $router, RouterOsService $ros)
    {
        if (! $ros->connectRouter($router)) {
            return back()->with('err', "Router {$router->session_name} tidak dapat dihubungi.");
        }
        $ros->comm('/system/shutdown');
        $ros->disconnect();
        return back()->with('ok', "Perintah shutdown dikirim ke {$router->session_name}.");
    }

    /** Live connectivity test (AJAX). */
    public function test(Router $router, RouterOsService $ros)
    {
        if (! $ros->connectRouter($router)) {
            return response()->json([
                'ok'      => false,
                'message' => "Tidak dapat terhubung ke {$router->host}:{$router->port}",
            ]);
        }
        $identity = $ros->comm('/system/identity/print');
        $ros->disconnect();

        return response()->json([
            'ok'       => true,
            'identity' => $identity[0]['name'] ?? '(unknown)',
            'message'  => 'Terhubung',
        ]);
    }

    private function validateRouter(Request $request, ?Router $router = null): array
    {
        $unique = $router ? ",{$router->id}" : '';
        return $request->validate([
            'session_name' => "required|string|max:100|unique:routers,session_name{$unique}",
            'host'         => 'required|string|max:150',
            'port'         => 'required|integer|min:1|max:65535',
            'ssl'          => 'sometimes|boolean',
            'api_user'     => 'required|string|max:100',
            'api_password' => ($router ? 'nullable' : 'required') . '|string|max:191',
            'hotspot_name' => 'nullable|string|max:150',
            'dns_name'     => 'nullable|string|max:150',
            'currency'     => 'nullable|string|max:10',
            'auto_reload'  => 'nullable|integer|min:1|max:600',
            'is_active'    => 'sometimes|boolean',
        ]) + [
            'ssl'       => $request->boolean('ssl'),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
