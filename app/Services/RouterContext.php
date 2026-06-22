<?php

namespace App\Services;

use App\Models\Router;

/**
 * Tracks which router the admin is currently managing (the legacy "session"
 * concept). The selected router id is stored in the PHP session; falls back to
 * the first active router.
 */
class RouterContext
{
    public const SESSION_KEY = 'active_router_id';

    public static function current(): ?Router
    {
        $id = session(self::SESSION_KEY);
        if ($id) {
            $router = Router::find($id);
            if ($router) {
                return $router;
            }
        }
        $router = Router::where('is_active', true)->orderBy('session_name')->first()
            ?? Router::orderBy('session_name')->first();

        // Demo mode: if no router exists yet, return a synthetic one so the fake
        // driver can render every screen on a fresh install.
        if (! $router && config('services.mikrotik.fake')) {
            $router = new Router([
                'session_name' => 'Demo (Fake)',
                'host'         => '10.0.0.1',
                'port'         => 8728,
                'api_user'     => 'admin',
                'is_active'    => true,
            ]);
            $router->id = 0;
        }

        return $router;
    }

    public static function setActive(int $id): void
    {
        session([self::SESSION_KEY => $id]);
    }
}
