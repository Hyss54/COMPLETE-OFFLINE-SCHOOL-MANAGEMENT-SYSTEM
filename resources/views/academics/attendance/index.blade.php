@extends('layouts.app')

@section('title', 'Student Attendance')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">Attendance Management</h4>
        <div class="text-muted small">Daily student attendance marking, automatic term percentages, and audited corrections.</div>
    </div>
    @if(auth()->user()->can('hr.view') || auth()->user()->can('academics.manage'))
        <a href="{{ route('academics.attendance.staff') }}" class="btn btn-sm btn-outline-primary">Staff Attendance</a>
    @endif
</div>

<div class="sms-card p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4"><label class="small fw-medium">Class</label><select name="class_id" class="form-select form-select-sm">@foreach($classes as $c)<option value="{{ $c->id }}" {{ $selectedClassId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="small fw-medium">Date</label><input type="date" name="date" value="{{ $date }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><button class="btn btn-sm btn-navy w-100">Load Register</button></div>
    </form>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="sms-card">
            <div class="sms-card-header">Daily Register — {{ $date }}</div>
            <form action="{{ route('academics.attendance.mark') }}" method="POST">
                @csrf
                <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                <input type="hidden" name="term_id" value="{{ $activeTerm?->id }}">
                <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
                <input type="hidden" name="attendance_date" value="{{ $date }}">
                <table class="table table-sm mb-0 align-middle">
                    <thead><tr><th>Student ID</th><th>Name</th><th>Status</th><th>Remarks</th></tr></thead>
                    <tbody>
                    @forelse($students as $st)
                        @php $rec = $existing[$st->id] ?? null; @endphp
                        <tr>
                            <td><code>{{ $st->student_id_number }}</code></td>
                            <td class="fw-semibold">{{ $st->full_name }}</td>
                            <td>
                                <select name="statuses[{{ $st->id }}]" class="form-select form-select-sm">
                                    @foreach(['present','absent','late','excused','sick_leave'] as $s)
                                        <option value="{{ $s }}" {{ ($rec?->status ?? 'present') === $s ? 'selected' : '' }}>{{ ucwords(str_replace('_',' ',$s)) }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td><input type="text" name="remarks[{{ $st->id }}]" value="{{ $rec?->remarks }}" class="form-control form-control-sm" placeholder="Optional note"></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No active students in this class.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                @if($students->isNotEmpty() && (auth()->user()->can('attendance.mark') || auth()->user()->can('attendance.correct')))
                    <div class="p-3 border-top"><button class="btn btn-navy btn-sm">Save Class Attendance</button></div>
                @endif
            </form>
        </div>

        @if($session && auth()->user()->can('attendance.correct'))
        <div class="sms-card mt-3">
            <div class="sms-card-header">Audited Attendance Correction</div>
            <div class="p-3">
                @foreach($session->entries as $entry)
                    <form action="{{ route('academics.attendance.correct', $entry) }}" method="POST" class="row g-1 align-items-center mb-1 small">
                        @csrf
                        <div class="col-4">{{ $entry->student->full_name }} (<strong>{{ $entry->status }}</strong>)</div>
                        <div class="col-3"><select name="new_status" class="form-select form-select-sm">@foreach(['present','absent','late','excused','sick_leave'] as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach</select></div>
                        <div class="col-3"><input type="text" name="reason" class="form-control form-control-sm" placeholder="Correction reason" required></div>
                        <div class="col-2"><button class="btn btn-sm btn-outline-warning w-100">Correct</button></div>
                    </form>
                @endforeach
            </div>
        </div>
        @endif
    </div>

    <div class="col-lg-5">
        <div class="sms-card">
            <div class="sms-card-header">Term Attendance Percentages</div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Student</th><th>Days</th><th>Present</th><th>%</th></tr></thead>
                <tbody>
                @forelse($reportSummary ?? [] as $row)
                    <tr>
                        <td class="small fw-semibold">{{ $row['student']->full_name }}</td>
                        <td class="small">{{ $row['summary']['total_days'] }}</td>
                        <td class="small">{{ $row['summary']['present_days'] }}</td>
                        <td><span class="badge {{ $row['summary']['percentage'] >= 75 ? 'bg-success' : 'bg-danger' }}">{{ $row['summary']['percentage'] }}%</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-3">No attendance data.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
