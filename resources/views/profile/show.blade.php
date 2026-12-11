@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
<div class="row g-3">
    <div class="col-lg-5">
        <div class="sms-card">
            <div class="sms-card-header"><i class="bi bi-person-badge me-2"></i>Account Profile</div>
            <div class="p-3">
                <dl class="row mb-0 small">
                    <dt class="col-sm-4 text-muted">Full Name</dt>
                    <dd class="col-sm-8 fw-semibold">{{ $user->full_name }}</dd>
                    <dt class="col-sm-4 text-muted">Username</dt>
                    <dd class="col-sm-8"><code>{{ $user->username }}</code></dd>
                    <dt class="col-sm-4 text-muted">Email</dt>
                    <dd class="col-sm-8">{{ $user->email ?? '—' }}</dd>
                    <dt class="col-sm-4 text-muted">Phone</dt>
                    <dd class="col-sm-8">{{ $user->phone ?? '—' }}</dd>
                    <dt class="col-sm-4 text-muted">Assigned Roles</dt>
                    <dd class="col-sm-8">
                        @foreach($user->roles as $role)
                            <span class="badge {{ $role->pivot->is_primary ? 'bg-primary' : 'bg-secondary' }}">{{ $role->name }}</span>
                        @endforeach
                    </dd>
                    <dt class="col-sm-4 text-muted">Departments</dt>
                    <dd class="col-sm-8">
                        @forelse($user->departments as $dept)
                            <span class="badge bg-light text-dark border">{{ $dept->name }}</span>
                        @empty
                            <span class="text-muted">None assigned</span>
                        @endforelse
                    </dd>
                    <dt class="col-sm-4 text-muted">Last Sign In</dt>
                    <dd class="col-sm-8">{{ $user->last_login_at?->format('d M Y H:i') ?? 'Current session' }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="sms-card mb-3">
            <div class="sms-card-header"><i class="bi bi-key me-2"></i>Update Password</div>
            <div class="p-3">
                <form action="{{ route('profile.password') }}" method="POST" class="row g-3">
                    @csrf
                    <div class="col-md-12">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">New Password</label>
                        <input type="password" name="password" class="form-control" required minlength="8">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="password_confirmation" class="form-control" required minlength="8">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-navy">Change Password</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="sms-card">
            <div class="sms-card-header"><i class="bi bi-bell me-2"></i>Internal Notifications</div>
            <div class="p-3">
                @forelse($notifications as $note)
                    <div class="d-flex justify-content-between align-items-start border-bottom pb-2 mb-2">
                        <div>
                            <div class="fw-semibold {{ $note->is_read ? 'text-muted' : '' }}">{{ $note->title }}</div>
                            <div class="small text-muted">{{ $note->body }}</div>
                        </div>
                        @if(!$note->is_read)
                            <form action="{{ route('notifications.read', $note->id) }}" method="POST">
                                @csrf
                                <button class="btn btn-sm btn-outline-primary">Mark Read</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="text-muted small">No internal notifications.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
