@extends('layouts.app')

@section('title', 'Promotion & Student Progression')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">Student Promotion &amp; Progression Engine</h4>
        <div class="text-muted small">Evaluate promotion criteria, override decisions if needed, and advance students non-destructively across academic years.</div>
    </div>
</div>

<div class="sms-card p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4"><label class="small fw-medium">From Academic Year</label><select name="from_year_id" class="form-select form-select-sm">@foreach($years as $y)<option value="{{ $y->id }}" {{ $fromYearId == $y->id ? 'selected' : '' }}>{{ $y->name }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="small fw-medium">Class</label><select name="from_class_id" class="form-select form-select-sm">@foreach($classes as $c)<option value="{{ $c->id }}" {{ $fromClassId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><button class="btn btn-sm btn-navy w-100">Evaluate Class</button></div>
    </form>
</div>

<div class="sms-card">
    <form action="{{ route('academics.promotions.execute') }}" method="POST" data-confirm="Execute selected promotion decisions? Previous academic history will be strictly preserved.">
        @csrf
        <input type="hidden" name="from_class_id" value="{{ $fromClassId }}">
        <input type="hidden" name="from_year_id" value="{{ $fromYearId }}">
        <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small">Next Class Target: <strong>{{ $fromClass?->nextClass?->name ?? ($fromClass?->is_terminal_class ? 'Terminal Class (Graduation)' : 'None') }}</strong></div>
            <div class="d-flex align-items-center gap-2">
                <label class="small fw-medium mb-0">Promote Into Year:</label>
                <select name="to_year_id" class="form-select form-select-sm" style="width:220px;" required>
                    @foreach($years as $y)
                        @if($y->id != $fromYearId)
                            <option value="{{ $y->id }}">{{ $y->name }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
        </div>
        <table class="table table-sm mb-0 align-middle">
            <thead><tr><th>Student ID</th><th>Name</th><th>Avg %</th><th>Att %</th><th>Failed Subj</th><th>Decision</th><th>Remarks</th></tr></thead>
            <tbody>
            @forelse($recommendations as $rec)
                @php $st = $rec['student']; @endphp
                <tr>
                    <td><code>{{ $st->student_id_number }}</code></td>
                    <td class="fw-semibold">{{ $st->full_name }}</td>
                    <td>{{ $rec['average_score'] }}%</td>
                    <td>{{ $rec['attendance_percent'] }}%</td>
                    <td>{{ $rec['failed_subjects'] }}</td>
                    <td>
                        <select name="decisions[{{ $st->id }}]" class="form-select form-select-sm">
                            @foreach(['promoted','repeated','probation','graduated','withdrawn'] as $dec)
                                <option value="{{ $dec }}" {{ $rec['recommended_decision'] === $dec ? 'selected' : '' }}>{{ ucfirst($dec) }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="text" name="remarks[{{ $st->id }}]" class="form-control form-control-sm" placeholder="Optional note"></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No active students in selected class.</td></tr>
            @endforelse
            </tbody>
        </table>
        @if($recommendations->isNotEmpty() && (auth()->user()->can('exams.approve') || auth()->user()->can('students.manage')))
            <div class="p-3 border-top">
                <button class="btn btn-navy btn-sm" data-lock-submit>Approve &amp; Execute Progression</button>
            </div>
        @endif
    </form>
</div>
@endsection
