@extends('layouts.app')

@section('title', 'Audit & Login Logs')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">Immutable Audit &amp; Authentication Logs</h4>
        <div class="text-muted small">Permanent tamper-evident record of critical administrative, academic, and security events.</div>
    </div>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'audit' ? 'active fw-semibold' : '' }}" href="{{ route('admin.audit.index', ['tab' => 'audit']) }}">System Audit Trail</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'logins' ? 'active fw-semibold' : '' }}" href="{{ route('admin.audit.index', ['tab' => 'logins']) }}">Login &amp; Lockout Logs</a>
    </li>
</ul>

@if($tab === 'logins')
    <div class="sms-card">
        <div class="p-3 border-bottom">
            <form method="GET" action="{{ route('admin.audit.index') }}" class="row g-2 align-items-end">
                <input type="hidden" name="tab" value="logins">
                <div class="col-md-4">
                    <select name="login_status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        @foreach(['success','failed','locked','logout','timeout'] as $st)
                            <option value="{{ $st }}" {{ request('login_status') === $st ? 'selected' : '' }}>{{ strtoupper($st) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2"><button class="btn btn-sm btn-navy">Filter</button></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0 align-middle">
                <thead><tr><th>Timestamp</th><th>Attempted Username</th><th>User</th><th>IP Address</th><th>Status</th><th>Reason</th></tr></thead>
                <tbody>
                @forelse($loginLogs as $log)
                    <tr>
                        <td class="small text-nowrap">{{ $log->logged_at?->format('Y-m-d H:i:s') }}</td>
                        <td><code>{{ $log->username_attempted }}</code></td>
                        <td class="small">{{ $log->user?->full_name ?? '—' }}</td>
                        <td class="small">{{ $log->ip_address }}</td>
                        <td><span class="badge {{ $log->status === 'success' ? 'bg-success' : ($log->status === 'locked' ? 'bg-danger' : 'bg-secondary') }}">{{ strtoupper($log->status) }}</span></td>
                        <td class="small text-muted">{{ $log->failure_reason ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">No login logs found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($loginLogs->hasPages())
            <div class="p-3 border-top">{{ $loginLogs->links() }}</div>
        @endif
    </div>
@else
    <div class="sms-card">
        <div class="p-3 border-bottom">
            <form method="GET" action="{{ route('admin.audit.index') }}" class="row g-2 align-items-end">
                <input type="hidden" name="tab" value="audit">
                <div class="col-md-4"><input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search action or description..."></div>
                <div class="col-md-3">
                    <select name="module" class="form-select form-select-sm">
                        <option value="">All Modules</option>
                        @foreach($modules as $m)
                            <option value="{{ $m }}" {{ request('module') === $m ? 'selected' : '' }}>{{ $m }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2"><button class="btn btn-sm btn-navy">Filter</button></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0 align-middle">
                <thead><tr><th>Timestamp</th><th>Actor</th><th>Module</th><th>Action</th><th>Description</th><th>IP</th></tr></thead>
                <tbody>
                @forelse($auditLogs as $log)
                    <tr>
                        <td class="small text-nowrap">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td class="small fw-medium">{{ $log->user?->username ?? 'system' }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $log->module }}</span></td>
                        <td><code>{{ $log->action }}</code></td>
                        <td class="small">{{ $log->description }}</td>
                        <td class="small text-muted">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">No audit entries found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($auditLogs->hasPages())
            <div class="p-3 border-top">{{ $auditLogs->links() }}</div>
        @endif
    </div>
@endif
@endsection
