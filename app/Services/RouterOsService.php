<?php

namespace App\Services;

use App\Models\Router;
use App\Support\Mikrotik\RouterosAPI;

/**
 * Thin Laravel wrapper around the ported RouterosAPI client.
 *
 * Responsibilities:
 *  - open a connection from a Router model (decrypts the API password via the
 *    model's "encrypted" cast)
 *  - expose comm()/connected()/disconnect() so controllers never touch the raw client
 *
 * The wire protocol itself lives untouched in App\Support\Mikrotik\RouterosAPI.
 */
class RouterOsService
{
    protected RouterosAPI $api;

    protected bool $connected = false;

    public function __construct()
    {
        $this->api = new RouterosAPI;
        $this->api->debug = false;
        $this->api->timeout = 5;
        $this->api->attempts = 2;
        $this->api->delay = 1;
    }

    /** Connect using a Router model. Returns true on success. */
    public function connectRouter(Router $router): bool
    {
        $this->api->port = $router->port ?: 8728;
        $this->api->ssl = (bool) $router->ssl;
        $this->connected = $this->api->connect(
            $router->host,
            $router->api_user,
            $router->api_password // decrypted by the model cast
        );

        return $this->connected;
    }

    /** Connect with explicit credentials (used by import/test flows). */
    public function connectRaw(string $host, string $user, string $password, int $port = 8728, bool $ssl = false): bool
    {
        $this->api->port = $port;
        $this->api->ssl = $ssl;
        $this->connected = $this->api->connect($host, $user, $password);

        return $this->connected;
    }

    public function connected(): bool
    {
        return $this->connected;
    }

    /** Run a RouterOS command, e.g. comm('/ppp/secret/print', ['?name' => 'budi']). */
    public function comm(string $command, array $args = []): array
    {
        $result = $this->api->comm($command, $args);

        // RouterosAPI can return a scalar for single-value replies (e.g. a count-only
        // "=ret=N"). Normalise to an array so the :array contract holds and callers
        // that index $r[0][...] never hit a TypeError.
        return is_array($result) ? $result : [['ret' => $result]];
    }

    public function raw(): RouterosAPI
    {
        return $this->api;
    }

    public function disconnect(): void
    {
        if ($this->connected) {
            $this->api->disconnect();
            $this->connected = false;
        }
    }
}
