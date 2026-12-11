<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Services\Security\AuditService;
use App\Services\Security\AuthSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly AuthSecurityService $authSecurity,
    ) {}

    public function index(Request $request): View
    {
        $query = User::with(['roles', 'departments'])->withTrashed();

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($roleId = $request->input('role_id')) {
            $query->whereHas('roles', fn ($q) => $q->where('roles.id', $roleId));
        }

        if ($status = $request->input('status')) {
            if ($status === 'active') {
                $query->whereNull('deleted_at')->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->whereNull('deleted_at')->where('is_active', false);
            } elseif ($status === 'archived') {
                $query->onlyTrashed();
            }
        } else {
            $query->whereNull('deleted_at');
        }

        $users = $query->orderBy('full_name')->paginate(15)->withQueryString();
        $roles = Role::orderBy('name')->get();
        $departments = Department::where('is_active', true)->orderBy('name')->get();

        return view('admin.users.index', compact('users', 'roles', 'departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:users,username'],
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'primary_role_id' => ['required', 'integer', 'exists:roles,id'],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
            'department_ids' => ['nullable', 'array'],
            'department_ids.*' => ['integer', 'exists:departments,id'],
            'must_change_password' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $user = User::create([
                'username' => $validated['username'],
                'full_name' => $validated['full_name'],
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'is_active' => $request->boolean('is_active', true),
                'must_change_password' => $request->boolean('must_change_password', true),
                'created_by' => Auth::id(),
            ]);

            $roleIds = collect($validated['role_ids'] ?? [])->push($validated['primary_role_id'])->unique();
            $roleSync = [];
            foreach ($roleIds as $rid) {
                $roleSync[$rid] = [
                    'is_primary' => ((int) $rid === (int) $validated['primary_role_id']),
                    'assigned_by' => Auth::id(),
                ];
            }
            $user->roles()->sync($roleSync);

            if (! empty($validated['department_ids'])) {
                $user->departments()->sync($validated['department_ids']);
            }

            $this->audit->log('users', 'create', "Created user {$user->username}", $user, null, [
                'username' => $user->username,
                'roles' => $roleIds->values()->all(),
            ]);
        });

        return redirect()->route('admin.users.index')->with('success', 'User account created successfully.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'primary_role_id' => ['required', 'integer', 'exists:roles,id'],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
            'department_ids' => ['nullable', 'array'],
            'department_ids.*' => ['integer', 'exists:departments,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($user->id === Auth::id() && ! $request->boolean('is_active', true)) {
            return back()->withErrors(['user' => 'You cannot deactivate your own active administrator account.']);
        }

        DB::transaction(function () use ($user, $validated, $request) {
            $old = ['username' => $user->username, 'full_name' => $user->full_name, 'is_active' => $user->is_active];

            $user->update([
                'username' => $validated['username'],
                'full_name' => $validated['full_name'],
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'is_active' => $request->boolean('is_active', true),
                'updated_by' => Auth::id(),
            ]);

            $roleIds = collect($validated['role_ids'] ?? [])->push($validated['primary_role_id'])->unique();
            $roleSync = [];
            foreach ($roleIds as $rid) {
                $roleSync[$rid] = [
                    'is_primary' => ((int) $rid === (int) $validated['primary_role_id']),
                    'assigned_by' => Auth::id(),
                ];
            }
            $user->roles()->sync($roleSync);
            $user->departments()->sync($validated['department_ids'] ?? []);

            $this->audit->log('users', 'update', "Updated user {$user->username}", $user, $old, [
                'username' => $user->username,
                'full_name' => $user->full_name,
                'is_active' => $user->is_active,
                'roles' => $roleIds->values()->all(),
            ]);
        });

        return back()->with('success', "Updated user {$user->username}.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'new_password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'must_change_password' => ['nullable', 'boolean'],
        ]);

        $this->authSecurity->adminResetPassword(
            $user,
            $validated['new_password'],
            $request->boolean('must_change_password', true),
            true
        );

        return back()->with('success', "Password reset and account unlocked for {$user->username}.");
    }

    public function unlock(User $user): RedirectResponse
    {
        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'updated_by' => Auth::id(),
        ])->save();

        $this->audit->log('users', 'unlock', "Unlocked account {$user->username}", $user);

        return back()->with('success', "Account {$user->username} unlocked.");
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->withErrors(['user' => 'You cannot archive your own account.']);
        }

        $user->update(['is_active' => false, 'updated_by' => Auth::id()]);
        $user->delete();

        $this->audit->log('users', 'archive', "Archived user {$user->username}", $user);

        return back()->with('success', "User {$user->username} archived.");
    }

    public function restore(int $id): RedirectResponse
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $user->restore();
        $user->update(['is_active' => true, 'updated_by' => Auth::id()]);

        $this->audit->log('users', 'restore', "Restored user {$user->username}", $user);

        return back()->with('success', "User {$user->username} restored.");
    }
}
