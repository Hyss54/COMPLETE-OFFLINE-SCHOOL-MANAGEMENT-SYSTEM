@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-0" style="color: var(--sms-navy-900);">
            {{ $primaryRole?->name ?? 'Institutional' }} Dashboard
        </h4>
        <div class="text-muted small">
            Welcome, <strong>{{ $user->full_name }}</strong>
            @if($activeAcademicYear)
                &middot; Active Context: <span class="fw-semibold text-dark">{{ $activeAcademicYear->name }}</span>
                @if($activeTerm) ({{ $activeTerm->name }}) @endif
            @endif
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @can('admissions.create')
            <a href="{{ route('admissions.create') }}" class="btn btn-sm btn-navy"><i class="bi bi-person-plus me-1"></i> New Admission</a>
        @endcan
        @can('students.view')
            <a href="{{ route('students.index') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-person-badge me-1"></i> Student Directory</a>
        @endcan
        @can('users.create')
            <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-people me-1"></i> Manage Users</a>
        @endcan
        @can('academic_structure.manage')
            <a href="{{ route('academic.structure.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-diagram-3 me-1"></i> Structure</a>
        @endcan
    </div>
</div>

<!-- Institutional KPIs -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="sms-card sms-stat-card p-3 h-100">
            <div class="text-muted small fw-semibold text-uppercase">Active Enrolled Students</div>
            <div class="d-flex align-items-baseline justify-content-between mt-2">
                <h3 class="fw-bold mb-0">{{ $stats['total_students'] }}</h3>
                <span class="badge bg-primary-subtle text-primary-emphasis">{{ $stats['male_students'] }} M &middot; {{ $stats['female_students'] }} F</span>
            </div>
            <div class="text-muted small mt-1">Withdrawn: {{ $stats['withdrawn_students'] }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="sms-card sms-stat-card warning p-3 h-100">
            <div class="text-muted small fw-semibold text-uppercase">Today's Attendance &amp; Staff</div>
            <div class="d-flex align-items-baseline justify-content-between mt-2">
                <h3 class="fw-bold mb-0">{{ $stats['today_attendance_pct'] }}%</h3>
                <span class="badge bg-warning-subtle text-warning-emphasis">Absent: {{ $stats['today_absent'] }}</span>
            </div>
            <div class="text-muted small mt-1">Teaching: {{ $stats['teaching_staff'] }} &middot; Non-Teaching: {{ $stats['non_teaching_staff'] }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="sms-card sms-stat-card success p-3 h-100">
            @can('finance.view')
                <div class="text-muted small fw-semibold text-uppercase">Fee Collections ({{ $smsSchool->currency_symbol ?? 'GH₵' }})</div>
                <div class="d-flex align-items-baseline justify-content-between mt-2">
                    <h4 class="fw-bold mb-0">{{ number_format((float) $stats['total_fee_collections'], 2) }}</h4>
                    <span class="badge bg-danger-subtle text-danger-emphasis">Due: {{ number_format((float) $stats['outstanding_school_fees'], 2) }}</span>
                </div>
                <div class="text-muted small mt-1">{{ $stats['total_subjects'] }} Subjects &middot; {{ $stats['total_departments'] }} Depts</div>
            @else
                <div class="text-muted small fw-semibold text-uppercase">Departments &amp; Subjects</div>
                <div class="d-flex align-items-baseline justify-content-between mt-2">
                    <h3 class="fw-bold mb-0">{{ $stats['total_subjects'] }}</h3>
                    <span class="badge bg-success-subtle text-success-emphasis">{{ $stats['total_departments'] }} Depts &middot; {{ $stats['total_programmes'] }} Progs</span>
                </div>
            @endcan
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="sms-card sms-stat-card warning p-3 h-100">
            <div class="text-muted small fw-semibold text-uppercase">Active System Accounts</div>
            <div class="d-flex align-items-baseline justify-content-between mt-2">
                <h3 class="fw-bold mb-0">{{ $stats['active_users'] }}</h3>
                <span class="badge bg-warning-subtle text-warning-emphasis">{{ $stats['total_users'] }} Total &middot; {{ $stats['total_roles'] }} Roles</span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="sms-card sms-stat-card {{ $serverHealth['database'] === 'connected' ? 'success' : 'danger' }} p-3 h-100">
            <div class="text-muted small fw-semibold text-uppercase">LAN Database Engine</div>
            <div class="d-flex align-items-baseline justify-content-between mt-2">
                <h5 class="fw-bold mb-0 text-uppercase">{{ $serverHealth['database'] }}</h5>
                <span class="badge bg-light text-dark border">{{ $serverHealth['database_latency_ms'] ?? '-' }} ms</span>
            </div>
            <div class="text-muted small mt-1">Disk Free: {{ $serverHealth['disk_free_gb'] }} GB / {{ $serverHealth['disk_total_gb'] }} GB</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <!-- Local Chart.js Academic Structure Distribution -->
    <div class="col-lg-7">
        <div class="sms-card h-100">
            <div class="sms-card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bar-chart-fill me-2"></i>Classes &amp; Arms by Educational Level</span>
                <span class="badge bg-light text-secondary border">Local Chart.js</span>
            </div>
            <div class="p-3">
                <canvas id="levelStructureChart" height="130"></canvas>
            </div>
        </div>
    </div>

    <!-- Upcoming Academic Calendar & Server Diagnostics -->
    <div class="col-lg-5 d-flex flex-column gap-3">
        <div class="sms-card">
            <div class="sms-card-header"><i class="bi bi-calendar-event me-2"></i>Upcoming Exams, Events &amp; Notices</div>
            <div class="p-3">
                @foreach($recentAnnouncements as $ann)
                    <div class="border-bottom pb-1 mb-2 small">
                        <span class="badge bg-info text-dark me-1">Notice</span><strong>{{ $ann->title }}</strong>
                    </div>
                @endforeach
                @foreach($upcomingExams as $ue)
                    <div class="border-bottom pb-1 mb-2 small">
                        <span class="badge bg-primary me-1">Exam</span><strong>{{ $ue->name }}</strong> ({{ $ue->start_date->format('d M') }})
                    </div>
                @endforeach
                @forelse($upcomingEvents as $event)
                    <div class="d-flex justify-content-between align-items-start border-bottom pb-2 mb-2">
                        <div>
                            <div class="fw-semibold">{{ $event->title }}</div>
                            <small class="text-muted">{{ $event->start_date->format('d M Y') }} – {{ $event->end_date->format('d M Y') }}</small>
                        </div>
                        <span class="badge bg-primary-subtle text-primary-emphasis text-uppercase">{{ $event->event_type }}</span>
                    </div>
                @empty
                    <div class="text-muted small">No upcoming calendar events scheduled for this academic year.</div>
                @endforelse
            </div>
        </div>

        <div class="sms-card">
            <div class="sms-card-header"><i class="bi bi-hdd-rack me-2"></i>Local Server Diagnostics</div>
            <div class="p-3 small">
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Server Host / LAN IP</span>
                    <span class="fw-semibold">{{ $serverHealth['server_host'] }} ({{ $serverHealth['server_ip'] }})</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">PHP Runtime</span>
                    <span class="fw-semibold">PHP {{ $serverHealth['php_version'] }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">MariaDB / MySQL Version</span>
                    <span class="fw-semibold">{{ $serverHealth['database_version'] ?? 'N/A' }}</span>
                </div>
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted">Modules Enabled</span>
                    <span>
                        <span class="badge {{ ($smsSchool->boarding_enabled ?? true) ? 'bg-success' : 'bg-secondary' }}">Boarding</span>
                        <span class="badge {{ ($smsSchool->transport_enabled ?? true) ? 'bg-success' : 'bg-secondary' }}">Transport</span>
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

@can('audit.view')
<div class="row g-3">
    <div class="col-lg-7">
        <div class="sms-card">
            <div class="sms-card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-activity me-2"></i>Recent System Audit Activity</span>
                <a href="{{ route('admin.audit.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 align-middle">
                    <thead>
                    <tr>
                        <th>Time</th>
                        <th>User</th>
                        <th>Module</th>
                        <th>Description</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($recentAudits as $log)
                        <tr>
                            <td class="text-nowrap small text-muted">{{ $log->created_at?->format('d M H:i') }}</td>
                            <td class="small fw-medium">{{ $log->user?->username ?? 'system' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $log->module }}</span></td>
                            <td class="small">{{ $log->description }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No audit entries recorded yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="sms-card">
            <div class="sms-card-header"><i class="bi bi-door-open me-2"></i>Recent Authentication Log</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 align-middle">
                    <thead>
                    <tr>
                        <th>Username</th>
                        <th>IP</th>
                        <th>Status</th>
                        <th>Time</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($recentLogins as $login)
                        <tr>
                            <td class="small fw-medium">{{ $login->username_attempted }}</td>
                            <td class="small text-muted">{{ $login->ip_address }}</td>
                            <td>
                                <span class="badge {{ $login->status === 'success' ? 'bg-success' : ($login->status === 'locked' ? 'bg-danger' : 'bg-secondary') }}">
                                    {{ strtoupper($login->status) }}
                                </span>
                            </td>
                            <td class="small text-muted">{{ $login->logged_at?->format('d M H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No login logs yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endcan
@endsection

@push('scripts')
<script>
(function () {
    const ctx = document.getElementById('levelStructureChart');
    if (!ctx || typeof Chart === 'undefined') return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($levelChartData['labels']),
            datasets: [
                {
                    label: 'Active Students',
                    data: @json($levelChartData['students']),
                    backgroundColor: '#157347',
                    borderRadius: 4
                },
                {
                    label: 'Classes',
                    data: @json($levelChartData['classes']),
                    backgroundColor: '#173a66',
                    borderRadius: 4
                },
                {
                    label: 'Class Streams / Arms',
                    data: @json($levelChartData['streams']),
                    backgroundColor: '#4dabf7',
                    borderRadius: 4
                }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
})();
</script>
@endpush
