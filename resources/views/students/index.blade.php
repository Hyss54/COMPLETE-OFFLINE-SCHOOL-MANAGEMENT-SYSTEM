@extends('layouts.app')

@section('title', 'Students Directory')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">Student Information Directory</h4>
        <div class="text-muted small">Search permanent student records across Kindergarten, Primary, JHS, and SHS.</div>
    </div>
    @can('students.manage')
        <a href="{{ route('students.create') }}" class="btn btn-navy"><i class="bi bi-person-plus me-1"></i> Direct Student Registration</a>
    @endcan
</div>

<div class="sms-card p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4"><input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Student ID, Admission No, or Name..."></div>
        <div class="col-md-2">
            <select name="level_id" class="form-select form-select-sm">
                <option value="">All Levels</option>
                @foreach($levels as $lvl)<option value="{{ $lvl->id }}" {{ request('level_id') == $lvl->id ? 'selected' : '' }}>{{ $lvl->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="class_id" class="form-select form-select-sm">
                <option value="">All Classes</option>
                @foreach($classes as $cls)<option value="{{ $cls->id }}" {{ request('class_id') == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                @foreach(['active','graduated','transferred','withdrawn','suspended'] as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-sm btn-navy w-100">Filter</button>
            <a href="{{ route('students.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="sms-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>Student ID</th>
                <th>Admission No</th>
                <th>Full Name</th>
                <th>Level &amp; Class</th>
                <th>Boarding</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($students as $st)
                <tr>
                    <td><code>{{ $st->student_id_number }}</code></td>
                    <td><small class="text-muted">{{ $st->admission_number }}</small></td>
                    <td>
                        <div class="fw-semibold">{{ $st->full_name }}</div>
                        <div class="small text-muted">{{ ucfirst($st->gender) }} &middot; DOB: {{ $st->date_of_birth->format('d M Y') }}</div>
                    </td>
                    <td class="small">
                        <strong>{{ $st->currentClass->name }}</strong>
                        @if($st->currentStream) ({{ $st->currentStream->name }}) @endif
                        <div class="text-muted">{{ $st->currentLevel->name }}</div>
                    </td>
                    <td><span class="badge bg-light text-dark border">{{ ucfirst($st->boarding_status) }}</span></td>
                    <td>
                        <span class="badge {{ $st->status === 'active' ? 'bg-success' : ($st->status === 'withdrawn' ? 'bg-danger' : 'bg-secondary') }}">
                            {{ ucfirst($st->status) }}
                        </span>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('students.show', $st) }}" class="btn btn-sm btn-outline-primary">Profile</a>
                        <a href="{{ route('students.id-card', $st) }}" class="btn btn-sm btn-outline-secondary">ID Card</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No student records found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($students->hasPages())
        <div class="p-3 border-top">{{ $students->links() }}</div>
    @endif
</div>
@endsection
