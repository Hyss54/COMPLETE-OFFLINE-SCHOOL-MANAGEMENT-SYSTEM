<?php

namespace App\Http\Middleware;

use App\Services\Security\AuthSecurityService;
use App\Services\System\SettingService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceSessionTimeout
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly AuthSecurityService $authSecurity,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if (! $user->is_active || $user->isLocked()) {
            $this->authSecurity->logout($request, 'logout', 'Session terminated due to inactive or locked account');
            return redirect()->route('login')->withErrors(['username' => 'Your account has been deactivated or locked.']);
        }

        $timeoutMinutes = max(5, (int) $this->settings->get('session_timeout_minutes', 30));
        $lastTs = (int) $request->session()->get('last_activity_ts', time());

        if ((time() - $lastTs) > ($timeoutMinutes * 60)) {
            $this->authSecurity->logout($request, 'timeout', "Session timed out after {$timeoutMinutes} minutes of inactivity");

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Session expired due to inactivity.'], 401);
            }

            return redirect()->route('login')->with('status', 'Your session expired due to inactivity. Please sign in again.');
        }

        $request->session()->put('last_activity_ts', time());

        if ($user->last_activity_at === null || $user->last_activity_at->diffInSeconds(now()) >= 60) {
            $user->forceFill(['last_activity_at' => now()])->saveQuietly();
        }

        if ($user->must_change_password && ! $request->routeIs('password.force.*', 'logout', 'api.health')) {
            return redirect()->route('password.force.edit');
        }

        return $next($request);
    }
}
