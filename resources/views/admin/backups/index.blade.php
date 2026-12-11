@extends('layouts.app')

@section('title', 'Backup & Disaster Recovery')

@section('content')
<h4 class="fw-bold mb-3" style="color:var(--sms-navy-900);">Local Backup &amp; Disaster Recovery Console</h4>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="sms-card h-100">
            <div class="sms-card-header"><i class="bi bi-cloud-arrow-down-fill me-2"></i>Run Manual Local Backup</div>
            <div class="p-3">
                <form action="{{ route('admin.backups.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-md-5">
                        <label class="small fw-medium">Backup Scope</label>
                        <select name="scope" class="form-select form-select-sm">
                            <option value="full">Full (Database + Uploaded Docs)</option>
                            <option value="database">MariaDB Database Only</option>
                            <option value="documents">Uploaded Documents Only</option>
                        </select>
                    </div>
                    <div class="col-md-7">
                        <label class="small fw-medium">Destination Path (Local / USB / LAN Share)</label>
                        <input type="text" name="custom_path" value="{{ $backupPath }}" class="form-control form-control-sm" placeholder="e.g. D:\SchoolBackups or \\NAS\Backups">
                    </div>
                    <div class="col-12 mt-2">
                        <button class="btn btn-sm btn-navy" data-lock-submit><i class="bi bi-archive-fill me-1"></i> Create Verified Backup Archive</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="sms-card h-100">
            <div class="sms-card-header"><i class="bi bi-clock-history me-2"></i>Scheduled Backup Configuration</div>
            <div class="p-3">
                <form action="{{ route('admin.backups.schedule') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-md-8">
                        <label class="small fw-medium">Default Backup Location</label>
                        <input type="text" name="backup_storage_path" value="{{ $backupPath }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-4">
                        <label class="small fw-medium">Daily Time</label>
                        <input type="time" name="backup_schedule_time" value="{{ $scheduleTime }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-12 mt-2">
                        <button class="btn btn-sm btn-outline-primary">Save Schedule &amp; Target Path</button>
                        <small class="text-muted ms-2">CLI: <code>php artisan sms:backup</code></small>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="sms-card mb-3">
    <div class="sms-card-header">Backup Archive History</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0 align-middle">
            <thead><tr><th>Backup Name</th><th>Scope</th><th>Size</th><th>SHA-256</th><th>Status</th><th>Created</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse($backupLogs as $bk)
                <tr>
                    <td class="fw-semibold">{{ $bk->backup_name }}<div class="small text-muted text-truncate" style="max-width:260px;">{{ $bk->file_path }}</div></td>
                    <td><span class="badge bg-light text-dark border">{{ strtoupper($bk->scope) }}</span></td>
                    <td class="small">{{ number_format($bk->file_size_bytes / 1024, 1) }} KB</td>
                    <td><code class="small">{{ substr((string)$bk->checksum_sha256, 0, 12) }}...</code></td>
                    <td><span class="badge {{ $bk->status === 'verified' ? 'bg-success' : ($bk->status === 'failed' ? 'bg-danger' : 'bg-primary') }}">{{ strtoupper($bk->status) }}</span></td>
                    <td class="small text-muted">{{ $bk->created_at?->format('d M Y H:i') }}</td>
                    <td class="text-end text-nowrap">
                        <form action="{{ route('admin.backups.verify', $bk) }}" method="POST" class="d-inline">@csrf <button class="btn btn-xs btn-outline-success py-0 px-2 small">Verify</button></form>
                        <a href="{{ route('admin.backups.download', $bk) }}" class="btn btn-xs btn-outline-primary py-0 px-2 small">Download</a>
                        @if(in_array($bk->scope, ['database', 'full'], true))
                            <button class="btn btn-xs btn-outline-danger py-0 px-2 small" data-bs-toggle="modal" data-bs-target="#restoreModal{{ $bk->id }}">Restore</button>
                        @endif
                    </td>
                </tr>

                <div class="modal fade" id="restoreModal{{ $bk->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <form action="{{ route('admin.backups.restore', $bk) }}" method="POST" class="modal-content">
                            @csrf
                            <div class="modal-header bg-danger text-white">
                                <h5 class="modal-title">Confirm Database Restoration</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <p class="small">Restoring <strong>{{ $bk->backup_name }}</strong> will replace current database state. A pre-restore safety backup will be created automatically.</p>
                                <label class="form-label small fw-semibold">Enter Super Administrator Password to Authorize *</label>
                                <input type="password" name="admin_password" class="form-control" required>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-danger">Authorize &amp; Restore</button>
                            </div>
                        </form>
                    </div>
                </div>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No backups created yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="sms-card">
    <div class="sms-card-header">Disaster Recovery Restore Logs</div>
    <table class="table table-sm mb-0">
        <thead><tr><th>Timestamp</th><th>Restored Backup</th><th>Status</th><th>Restored By</th><th>Notes</th></tr></thead>
        <tbody>
        @forelse($restoreLogs as $rl)
            <tr><td class="small">{{ $rl->created_at?->format('d M Y H:i') }}</td><td>{{ $rl->backup?->backup_name ?? $rl->source_path }}</td><td><span class="badge bg-success">{{ strtoupper($rl->status) }}</span></td><td class="small">{{ $rl->restorer->full_name }}</td><td class="small">{{ $rl->notes }}</td></tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-3">No restore operations performed.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
