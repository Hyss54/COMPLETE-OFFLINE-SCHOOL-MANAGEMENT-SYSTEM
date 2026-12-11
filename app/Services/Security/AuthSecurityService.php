<?php

namespace App\Services\Security;

use App\Models\LoginLog;
use App\Models\User;
use App\Services\System\SettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthSecurityService
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly AuditService $audit,
    ) {}

    /**
     * Attempt local login with brute-force lockout and immutable login logging.
     *
     * @return array{ok: bool, message: string, user?: User}
     */
    public function attemptLogin(string $username, string $password, bool $remember, Request $request): array
    {
        $maxAttempts = max(3, (int) $this->settings->get('max_login_attempts', 5));
        $lockMinutes = max(1, (int) $this->settings->get('lockout_duration_minutes', 15));

        /** @var User|null $user */
        $user = User::where('username', $username)
            ->orWhere('email', $username)
            ->first();

        if (! $user) {
            $this->recordLoginLog(null, $username, 'failed', 'Account not found', $request);
            return ['ok' => false, 'message' => 'Invalid username or password.'];
        }

        if (! $user->is_active) {
            $this->recordLoginLog($user->id, $username, 'failed', 'Account deactivated', $request);
            return ['ok' => false, 'message' => 'Your account is deactivated. Contact the Super Administrator.'];
        }

        if ($user->isLocked()) {
            $minutesLeft = max(1, (int) ceil(now()->diffInSeconds($user->locked_until) / 60));
            $this->recordLoginLog($user->id, $username, 'locked', 'Account temporarily locked', $request);
            return ['ok' => false, 'message' => "Account is locked due to repeated failed attempts. Try again in {$minutesLeft} minute(s) or ask an administrator to unlock it."];
        }

        if (! Hash::check($password, $user->password)) {
            $attempts = $user->failed_login_attempts + 1;
            $updates = ['failed_login_attempts' => $attempts];
            $status = 'failed';
            $reason = 'Incorrect password';

            if ($attempts >= $maxAttempts) {
                $updates['locked_until'] = now()->addMinutes($lockMinutes);
                $status = 'locked';
                $reason = "Exceeded {$maxAttempts} failed login attempts";
            }

            $user->forceFill($updates)->save();
            $this->recordLoginLog($user->id, $username, $status, $reason, $request);

            if ($status === 'locked') {
                return ['ok' => false, 'message' => "Too many failed attempts. Account locked for {$lockMinutes} minutes."];
            }

            $remaining = $maxAttempts - $attempts;
            return ['ok' => false, 'message' => "Invalid username or password. ({$remaining} attempt(s) remaining before lockout)"];
        }

        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_activity_at' => now(),
        ])->save();

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->put('last_activity_ts', time());

        $this->recordLoginLog($user->id, $username, 'success', null, $request);
        $this->audit->log('auth', 'login', "User {$user->username} signed in", $user, null, null, $user->id, $request);

        return ['ok' => true, 'message' => 'Signed in successfully.', 'user' => $user];
    }

    public function logout(Request $request, string $status = 'logout', ?string $reason = null): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user) {
            $this->recordLoginLog($user->id, $user->username, $status, $reason, $request);
            $this->audit->log('auth', $status, $reason ?? "User {$user->username} signed out", $user, null, null, $user->id, $request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public function adminResetPassword(User $targetUser, string $newPassword, bool $forceChange = true, bool $unlock = true): void
    {
        $targetUser->forceFill([
            'password' => $newPassword,
            'must_change_password' => $forceChange,
            'failed_login_attempts' => $unlock ? 0 : $targetUser->failed_login_attempts,
            'locked_until' => $unlock ? null : $targetUser->locked_until,
            'updated_by' => Auth::id(),
        ])->save();

        $this->audit->log(
            'users',
            'admin_password_reset',
            "Administrator reset password for {$targetUser->username}",
            $targetUser
        );
    }

    private function recordLoginLog(?int $userId, string $username, string $status, ?string $reason, Request $request): void
    {
        LoginLog::create([
            'user_id' => $userId,
            'username_attempted' => substr($username, 0, 100),
            'ip_address' => $request->ip() ?? '127.0.0.1',
            'user_agent' => substr((string) ($request->userAgent() ?? 'Unknown'), 0, 255),
            'status' => $status,
            'failure_reason' => $reason,
            'logged_at' => now(),
        ]);
    }
}
