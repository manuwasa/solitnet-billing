<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Router;
use App\Services\RouterContext;
use App\Services\RouterOsService;

/**
 * Gives a controller a connected RouterOsService for the currently-selected
 * router. Connection failures are non-fatal: $this->connected stays false and
 * the view shows a "not connected" banner instead of crashing — important so
 * screens render even when the router is unreachable.
 */
trait ConnectsToRouter
{
    protected ?Router $activeRouter = null;
    protected ?RouterOsService $ros = null;
    protected bool $connected = false;

    protected function bootRouter(): void
    {
        $this->activeRouter = RouterContext::current();
        if (! $this->activeRouter) {
            return;
        }
        $this->ros = app(RouterOsService::class);
        $this->connected = $this->ros->connectRouter($this->activeRouter);
    }

    protected function disconnectRouter(): void
    {
        if ($this->ros && $this->connected) {
            $this->ros->disconnect();
        }
    }

    /** Resolve a RouterOS .id for a record matched by a field (e.g. name). */
    protected function findId(string $path, string $field, string $value): ?string
    {
        $rows = $this->ros->comm($path, ["?{$field}" => $value]);
        return $rows[0]['.id'] ?? null;
    }
}
