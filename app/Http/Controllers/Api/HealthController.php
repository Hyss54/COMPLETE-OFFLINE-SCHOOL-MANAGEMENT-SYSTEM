<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\System\ServerHealthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class HealthController extends Controller
{
    public function __invoke(ServerHealthService $health): JsonResponse
    {
        $status = $health->status();

        if (! Auth::check()) {
            return response()->json([
                'status' => $status['status'],
                'database' => $status['database'],
                'offline_mode' => true,
                'checked_at' => $status['checked_at'],
            ], $status['database'] === 'connected' ? 200 : 503);
        }

        return response()->json($status, $status['database'] === 'connected' ? 200 : 503);
    }
}
