@extends('layouts.app')

@section('title', 'Admissions & Enrolment')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">Admissions &amp; Enrolment</h4>
        <div class="text-muted small">Application intake, entrance assessment, approval, and permanent student placement.</div>
    </div>
    @can('admissions.create')
        <a href="{{ route('admissions.create') }}" class="btn btn-navy"><i class="bi bi-person-plus-fill me-1"></i> New Application</a>
    @endcan
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="sms-card p-3"><div class="small text-muted">Total Applications</div><h4 class="fw-bold mb-0">{{ $counts['total'] }}</h4></div></div>
    <div class="col-md-3"><div class="sms-card p-3 border-start border-4 border-warning"><div class="small text-muted">Pending Review</div><h4 class="fw-bold mb-0">{{ $counts['pending'] }}</h4></div></div>
    <div class="col-md-3"><div class="sms-card p-3 border-start border-4 border-success"><div class="small text-muted">Enrolled</div><h4 class="fw-bold mb-0">{{ $counts['enrolled'] }}</h4></div></div>
    <div class="col-md-3"><div class="sms-card p-3 border-start border-4 border-danger"><div class="small text-muted">Rejected</div><h4 class="fw-bold mb-0">{{ $counts['rejected'] }}</h4></div></div>
</div>

<div class="sms-card p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4"><input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Application No or Applicant Name..."></div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                @foreach(['submitted','under_review','assessed','approved','enrolled','rejected'] as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucwords(str_replace('_',' ',$st)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="level_id" class="form-select form-select-sm">
                <option value="">All Levels</option>
                @foreach($levels as $lvl)
                    <option value="{{ $lvl->id }}" {{ request('level_id') == $lvl->id ? 'selected' : '' }}>{{ $lvl->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-sm btn-navy w-100">Filter</button>
            <a href="{{ route('admissions.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="sms-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>Application No</th>
                <th>Applicant Name</th>
                <th>Preferred Class</th>
                <th>Score</th>
                <th>Status</th>
                <th>Student ID</th>
                <th class="text-end">Action</th>
            </tr>
            </thead>
            <tbody>
            @forelse($applications as $app)
                <tr>
                    <td><code>{{ $app->application_no }}</code></td>
                    <td>
                        <div class="fw-semibold">{{ $app->full_name }}</div>
                        <div class="small text-muted">{{ ucfirst($app->gender) }} &middot; DOB: {{ $app->date_of_birth->format('d M Y') }}</div>
                    </td>
                    <td class="small">{{ $app->preferredClass->name }} ({{ $app->preferredLevel->code }})</td>
                    <td>{{ $app->entrance_score ?? '—' }}</td>
                    <td>
                        <span class="badge {{ $app->status === 'enrolled' ? 'bg-success' : ($app->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">
                            {{ ucwords(str_replace('_', ' ', $app->status)) }}
                        </span>
                    </td>
                    <td>
                        @if($app->enrolledStudent)
                            <a href="{{ route('students.show', $app->enrolledStudent) }}"><code>{{ $app->enrolledStudent->student_id_number }}</code></a>
                        @else
                            <span class="text-muted small">—</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('admissions.show', $app) }}" class="btn btn-sm btn-outline-primary">Review</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No admission applications recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($applications->hasPages())
        <div class="p-3 border-top">{{ $applications->links() }}</div>
    @endif
</div>
@endsection
