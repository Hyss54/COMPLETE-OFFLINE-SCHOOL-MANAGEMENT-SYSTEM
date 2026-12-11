@extends('layouts.app')

@section('title', 'User Accounts')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">User Accounts &amp; Access Control</h4>
        <div class="text-muted small">Manage institutional accounts, RBAC roles, departments, lockouts, and admin password resets.</div>
    </div>
    @can('users.create')
        <button class="btn btn-navy" data-bs-toggle="modal" data-bs-target="#createUserModal">
            <i class="bi bi-person-plus-fill me-1"></i> New User Account
        </button>
    @endcan
</div>

<!-- Filters -->
<div class="sms-card p-3 mb-3">
    <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-medium">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Name, username, or email...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-medium">Role</label>
            <select name="role_id" class="form-select form-select-sm">
                <option value="">All Roles</option>
                @foreach($roles as $role)
                    <option value="{{ $role->id }}" {{ request('role_id') == $role->id ? 'selected' : '' }}>{{ $role->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-medium">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="" {{ request('status') === null ? 'selected' : '' }}>Active &amp; Inactive</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active Only</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Deactivated</option>
                <option value="archived" {{ request('status') === 'archived' ? 'selected' : '' }}>Archived</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-navy w-100">Filter</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<!-- Users Table -->
<div class="sms-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>Full Name</th>
                <th>Username</th>
                <th>Roles</th>
                <th>Departments</th>
                <th>Status</th>
                <th>Last Login</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($users as $u)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $u->full_name }}</div>
                        <div class="small text-muted">{{ $u->email ?? $u->phone ?? 'No contact' }}</div>
                    </td>
                    <td><code>{{ $u->username }}</code></td>
                    <td>
                        @foreach($u->roles as $r)
                            <span class="badge {{ $r->pivot->is_primary ? 'bg-primary' : 'bg-secondary' }}">{{ $r->name }}</span>
                        @endforeach
                    </td>
                    <td>
                        @forelse($u->departments as $d)
                            <span class="badge bg-light text-dark border">{{ $d->code }}</span>
                        @empty
                            <span class="text-muted small">—</span>
                        @endforelse
                    </td>
                    <td>
                        @if($u->trashed())
                            <span class="badge bg-dark">Archived</span>
                        @elseif($u->isLocked())
                            <span class="badge bg-danger">Locked</span>
                        @elseif($u->is_active)
                            <span class="badge bg-success">Active</span>
                        @else
                            <span class="badge bg-secondary">Inactive</span>
                        @endif
                    </td>
                    <td class="small text-muted">{{ $u->last_login_at?->format('d M Y H:i') ?? 'Never' }}</td>
                    <td class="text-end text-nowrap">
                        @if($u->trashed())
                            @can('users.delete')
                                <form action="{{ route('admin.users.restore', $u->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-success">Restore</button>
                                </form>
                            @endcan
                        @else
                            @can('users.update')
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUserModal{{ $u->id }}">Edit</button>
                            @endcan
                            @can('users.reset_password')
                                <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#resetPwdModal{{ $u->id }}">Reset Password</button>
                                @if($u->isLocked())
                                    <form action="{{ route('admin.users.unlock', $u) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-success">Unlock</button>
                                    </form>
                                @endif
                            @endcan
                            @can('users.delete')
                                @if($u->id !== auth()->id())
                                    <form action="{{ route('admin.users.destroy', $u) }}" method="POST" class="d-inline" data-confirm="Archive user {{ $u->username }}?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Archive</button>
                                    </form>
                                @endif
                            @endcan
                        @endif
                    </td>
                </tr>

                <!-- Edit User Modal -->
                @can('users.update')
                <div class="modal fade" id="editUserModal{{ $u->id }}" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <form action="{{ route('admin.users.update', $u) }}" method="POST" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header">
                                <h5 class="modal-title">Edit Account: {{ $u->username }}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Username</label>
                                    <input type="text" name="username" class="form-control" value="{{ $u->username }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="full_name" class="form-control" value="{{ $u->full_name }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" value="{{ $u->email }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone</label>
                                    <input type="text" name="phone" class="form-control" value="{{ $u->phone }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Primary Role</label>
                                    <select name="primary_role_id" class="form-select" required>
                                        @foreach($roles as $role)
                                            <option value="{{ $role->id }}" {{ $u->primaryRole()?->id === $role->id ? 'selected' : '' }}>{{ $role->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Additional Roles</label>
                                    <select name="role_ids[]" class="form-select" multiple size="4">
                                        @foreach($roles as $role)
                                            <option value="{{ $role->id }}" {{ $u->roles->contains('id', $role->id) ? 'selected' : '' }}>{{ $role->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label">Departments</label>
                                    <select name="department_ids[]" class="form-select" multiple size="3">
                                        @foreach($departments as $dept)
                                            <option value="{{ $dept->id }}" {{ $u->departments->contains('id', $dept->id) ? 'selected' : '' }}>{{ $dept->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="act{{ $u->id }}" {{ $u->is_active ? 'checked' : '' }}>
                                        <label class="form-check-label" for="act{{ $u->id }}">Account Active</label>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-navy">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
                @endcan

                <!-- Admin Reset Password Modal -->
                @can('users.reset_password')
                <div class="modal fade" id="resetPwdModal{{ $u->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <form action="{{ route('admin.users.reset-password', $u) }}" method="POST" class="modal-content">
                            @csrf
                            <div class="modal-header">
                                <h5 class="modal-title">Admin Password Reset: {{ $u->username }}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">Temporary / New Password</label>
                                    <input type="password" name="new_password" class="form-control" required minlength="8">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Confirm Password</label>
                                    <input type="password" name="new_password_confirmation" class="form-control" required minlength="8">
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="must_change_password" value="1" id="mcp{{ $u->id }}" checked>
                                    <label class="form-check-label" for="mcp{{ $u->id }}">Require user to change password on next sign-in</label>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-warning">Reset Password &amp; Unlock</button>
                            </div>
                        </form>
                    </div>
                </div>
                @endcan
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No user accounts match your filter.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($users->hasPages())
        <div class="p-3 border-top">{{ $users->links() }}</div>
    @endif
</div>

<!-- Create User Modal -->
@can('users.create')
<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('admin.users.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Create New User Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-6">
                    <label class="form-label">Username *</label>
                    <input type="text" name="username" class="form-control" required placeholder="e.g. j.mensah">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Initial Password *</label>
                    <input type="password" name="password" class="form-control" required minlength="8">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Confirm Password *</label>
                    <input type="password" name="password_confirmation" class="form-control" required minlength="8">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Primary Role *</label>
                    <select name="primary_role_id" class="form-select" required>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Departments</label>
                    <select name="department_ids[]" class="form-select" multiple size="4">
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 d-flex gap-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="newIsActive" checked>
                        <label class="form-check-label" for="newIsActive">Active</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="must_change_password" value="1" id="newMcp" checked>
                        <label class="form-check-label" for="newMcp">Force password change at first login</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-navy">Create Account</button>
            </div>
        </form>
    </div>
</div>
@endcan
@endsection
