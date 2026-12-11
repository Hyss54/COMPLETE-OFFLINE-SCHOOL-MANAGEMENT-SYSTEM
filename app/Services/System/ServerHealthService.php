<?php

namespace App\Services\System;

use Illuminate\Support\Facades\DB;
use Throwable;

class ServerHealthService
{
    /**
     * Inspect local server, MariaDB connectivity, and disk capacity.
     *
     * @return array<string, mixed>
     */
    public function status(): array
    {
        $dbConnected = false;
        $dbVersion = null;
        $dbLatencyMs = null;
        $dbError = null;

        $start = microtime(true);
        try {
            $row = DB::selectOne('SELECT VERSION() AS version');
            $dbConnected = true;
            $dbVersion = $row->version ?? 'Connected';
            $dbLatencyMs = round((microtime(true) - $start) * 1000, 2);
        } catch (Throwable $e) {
            $dbError = $e->getMessage();
        }

        $storagePath = storage_path();
        $diskFree = @disk_free_space($storagePath) ?: 0;
        $diskTotal = @disk_total_space($storagePath) ?: 1;

        return [
            'status' => $dbConnected ? 'healthy' : 'degraded',
            'database' => $dbConnected ? 'connected' : 'disconnected',
            'database_driver' => config('database.default'),
            'database_name' => config('database.connections.' . config('database.default') . '.database'),
            'database_version' => $dbVersion,
            'database_latency_ms' => $dbLatencyMs,
            'database_error' => $dbError,
            'php_version' => PHP_VERSION,
            'server_host' => request()->getHttpHost(),
            'server_ip' => $_SERVER['SERVER_ADDR'] ?? gethostbyname(gethostname()),
            'disk_free_gb' => round($diskFree / 1073741824, 2),
            'disk_total_gb' => round($diskTotal / 1073741824, 2),
            'disk_used_percent' => round((($diskTotal - $diskFree) / $diskTotal) * 100, 1),
            'offline_mode' => true,
            'checked_at' => now()->toIso8601String(),
        ];
    }
}
