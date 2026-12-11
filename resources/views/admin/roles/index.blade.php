@extends('layouts.app')

@section('title', 'Roles & Permissions')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">RBAC Roles &amp; Permission Matrix</h4>
        <div class="text-muted small">All 17 institutional roles plus custom roles. Permissions are enforced on both UI and backend routes.</div>
    </div>
    @can('roles.manage')
        <button class="btn btn-navy" data-bs-toggle="modal" data-bs-target="#createRoleModal">
            <i class="bi bi-plus-circle me-1"></i> Create Custom Role
        </button>
    @endcan
</div>

<div class="row g-3">
    @foreach($roles as $role)
        <div class="col-lg-6">
            <div class="sms-card h-100">
                <div class="sms-card-header d-flex justify-content-between align-items-center">
                    <div>
                        <span>{{ $role->name }}</span>
                        <code class="ms-2 small text-muted">{{ $role->slug }}</code>
                    </div>
                    <span class="badge bg-light text-dark border">{{ $role->users_count }} user(s) &middot; {{ $role->permissions->count() }} perms</span>
                </div>
                <div class="p-3">
                    <p class="small text-muted mb-2">{{ $role->description }}</p>
                    <div class="mb-3 d-flex flex-wrap gap-1">
                        @foreach($role->permissions->take(10) as $perm)
                            <span class="badge bg-primary-subtle text-primary-emphasis">{{ $perm->slug }}</span>
                        @endforeach
                        @if($role->permissions->count() > 10)
                            <span class="badge bg-secondary">+{{ $role->permissions->count() - 10 }} more</span>
                        @endif
                    </div>
                    @can('roles.manage')
                        @if($role->slug !== 'super_admin')
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editRolePermsModal{{ $role->id }}">
                                <i class="bi bi-sliders me-1"></i> Configure Permissions
                            </button>
                        @else
                            <span class="badge bg-success-subtle text-success-emphasis">Full Unconditional Access</span>
                        @endif
                    @endcan
                </div>
            </div>
        </div>

        @can('roles.manage')
        @if($role->slug !== 'super_admin')
        <div class="modal fade" id="editRolePermsModal{{ $role->id }}" tabindex="-1">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <form action="{{ route('admin.roles.permissions', $role) }}" method="POST" class="modal-content">
                    @csrf @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title">Configure Permissions — {{ $role->name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            @foreach($permissionsByModule as $module => $perms)
                                <div class="col-md-4">
                                    <div class="border rounded p-2 h-100 bg-light">
                                        <div class="fw-bold text-uppercase small text-primary mb-2">{{ str_replace('_', ' ', $module) }}</div>
                                        @foreach($perms as $perm)
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="permission_ids[]" value="{{ $perm->id }}"
                                                       id="r{{ $role->id }}p{{ $perm->id }}"
                                                       {{ $role->permissions->contains('id', $perm->id) ? 'checked' : '' }}>
                                                <label class="form-check-label small" for="r{{ $role->id }}p{{ $perm->id }}" title="{{ $perm->description }}">
                                                    {{ $perm->name }}
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-navy">Save Role Permissions</button>
                    </div>
                </form>
            </div>
        </div>
        @endif
        @endcan
    @endforeach
</div>

@can('roles.manage')
<div class="modal fade" id="createRoleModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('admin.roles.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Create Custom Role</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Role Name *</label>
                    <input type="text" name="name" class="form-control" required placeholder="e.g. Senior Housemaster">
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <input type="text" name="description" class="form-control">
                </div>
                <label class="form-label fw-semibold">Assign Permissions</label>
                <div class="row g-2" style="max-height:300px;overflow-y:auto;">
                    @foreach($permissionsByModule as $module => $perms)
                        <div class="col-md-6">
                            <div class="border rounded p-2">
                                <div class="fw-bold small text-uppercase text-primary mb-1">{{ str_replace('_', ' ', $module) }}</div>
                                @foreach($perms as $perm)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="permission_ids[]" value="{{ $perm->id }}" id="newrp{{ $perm->id }}">
                                        <label class="form-check-label small" for="newrp{{ $perm->id }}">{{ $perm->name }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-navy">Create Role</button>
            </div>
        </form>
    </div>
</div>
@endcan
@endsection
