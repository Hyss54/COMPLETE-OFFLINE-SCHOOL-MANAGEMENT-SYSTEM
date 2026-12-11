<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\Security\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(): View
    {
        $roles = Role::with('permissions')->withCount('users')->orderBy('id')->get();
        $permissionsByModule = Permission::orderBy('module')->orderBy('id')->get()->groupBy('module');

        return view('admin.roles.index', compact('roles', 'permissionsByModule'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
            'description' => ['nullable', 'string', 'max:255'],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $slug = Str::slug($validated['name'], '_');
        if (Role::where('slug', $slug)->exists()) {
            $slug .= '_' . rand(10, 99);
        }

        DB::transaction(function () use ($validated, $slug) {
            $role = Role::create([
                'name' => $validated['name'],
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
                'is_system' => false,
                'dashboard_route' => 'dashboard',
            ]);

            $role->permissions()->sync($validated['permission_ids'] ?? []);
            $this->audit->log('roles', 'create', "Created custom role {$role->name}", $role);
        });

        return back()->with('success', 'Custom role created successfully.');
    }

    public function updatePermissions(Request $request, Role $role): RedirectResponse
    {
        if ($role->slug === 'super_admin') {
            return back()->withErrors(['role' => 'Super Administrator retains full system permissions and cannot be restricted.']);
        }

        $validated = $request->validate([
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $oldPerms = $role->permissions()->pluck('slug')->all();

        DB::transaction(function () use ($role, $validated, $oldPerms) {
            $role->permissions()->sync($validated['permission_ids'] ?? []);
            $newPerms = $role->permissions()->pluck('slug')->all();

            $this->audit->log(
                'roles',
                'update_permissions',
                "Updated permissions for role {$role->name}",
                $role,
                ['permissions' => $oldPerms],
                ['permissions' => $newPerms]
            );
        });

        return back()->with('success', "Permissions updated for {$role->name}.");
    }
}
