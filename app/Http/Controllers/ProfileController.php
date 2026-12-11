<?php

namespace App\Http\Controllers;

use App\Services\Security\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(): View
    {
        $user = Auth::user()->load('roles', 'departments');
        $notifications = $user->notificationLogs()->latest('created_at')->limit(15)->get();

        return view('profile.show', compact('user', 'notifications'));
    }

    public function updatePassword(Request $request, AuditService $audit): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
        }

        $user->forceFill([
            'password' => $validated['password'],
            'updated_by' => $user->id,
        ])->save();

        $audit->log('auth', 'self_password_change', "User {$user->username} updated own password", $user);

        return back()->with('success', 'Your password has been updated.');
    }

    public function markNotificationRead(int $id): RedirectResponse
    {
        Auth::user()->notificationLogs()->where('id', $id)->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return back();
    }
}
