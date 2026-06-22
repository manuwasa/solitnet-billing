<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * A MikroTik router/session the panel connects to.
 * Replaces the legacy flat-file config (include/config.php).
 */
class Router extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'session_name', 'host', 'port', 'ssl', 'api_user', 'api_password',
        'hotspot_name', 'dns_name', 'currency', 'auto_reload', 'interface',
        'idle_timeout', 'live_report', 'is_active',
    ];

    protected $hidden = ['api_password'];

    protected function casts(): array
    {
        return [
            'api_password' => 'encrypted', // Laravel app-key encryption at rest
            'ssl'          => 'boolean',
            'live_report'  => 'boolean',
            'is_active'    => 'boolean',
            'port'         => 'integer',
            'auto_reload'  => 'integer',
        ];
    }
}
