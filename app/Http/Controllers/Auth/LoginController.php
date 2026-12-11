<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Security\AuditService;
use App\Services\Security\AuthSecurityService;
use App\Services\System\ServerHealthService;
use App\Services\System\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private readonly AuthSecurityService $authSecurity,
        private readonly ServerHealthService $health,
        private readonly SettingService $settings,
        private readonly AuditService $audit,
    ) {}

    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login', [
            'school' => $this->settings->school(),
            'health' => $this->health->status(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        $result = $this->authSecurity->attemptLogin(
            trim($credentials['username']),
            $credentials['password'],
            $request->boolean('remember'),
            $request
        );

        if (! $result['ok']) {
            return back()
                ->withInput($request->only('username', 'remember'))
                ->withErrors(['username' => $result['message']]);
        }

        if ($result['user']->must_change_password) {
            return redirect()->route('password.force.edit')
                ->with('status', 'Please set a new personal password before continuing.');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->authSecurity->logout($request, 'logout', 'User signed out');
        return redirect()->route('login')->with('status', 'You have been signed out.');
    }

    public function editForcedPassword(): View|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->must_change_password) {
            return redirect()->route('dashboard');
        }

        return view('auth.force-password', ['user' => $user]);
    }

    public function updateForcedPassword(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user->forceFill([
            'password' => $validated['password'],
            'must_change_password' => false,
            'updated_by' => $user->id,
        ])->save();

        $this->audit->log('auth', 'password_changed', "User {$user->username} completed required password change", $user);

        return redirect()->route('dashboard')->with('success', 'Password updated successfully.');
    }
}
