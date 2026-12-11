@extends('layouts.app')

@section('title', 'Timetable Management')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">Timetable Management &amp; Conflict Detection</h4>
        <div class="text-muted small">Schedule periods, breaks, double periods, and rooms with automatic teacher/class/room conflict rejection.</div>
    </div>
    <button onclick="window.print()" class="btn btn-sm btn-outline-secondary no-print"><i class="bi bi-printer me-1"></i> Print Timetable</button>
</div>

<div class="sms-card p-3 mb-3 no-print">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="small fw-medium">View Class Timetable</label>
            <select name="class_id" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach($classes as $c)<option value="{{ $c->id }}" {{ $selectedClassId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="small fw-medium">Or Individual Teacher Timetable</label>
            <select name="teacher_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">-- Select Teacher --</option>
                @foreach($teachers as $t)<option value="{{ $t->id }}" {{ $selectedTeacherId == $t->id ? 'selected' : '' }}>{{ $t->full_name }}</option>@endforeach
            </select>
        </div>
    </form>
</div>

<div class="row g-3">
    <div class="col-lg-{{ auth()->user()->can('academics.manage') ? '8' : '12' }}">
        <div class="sms-card mb-3">
            <div class="sms-card-header">{{ $timetable?->title ?? 'Class Timetable' }} ({{ $activeTerm?->name }})</div>
            <div class="table-responsive">
                @php
                    $days = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday'];
                    $entryMap = $timetable ? $timetable->entries->keyBy(fn($e) => $e->day_of_week.'_'.$e->period_id) : collect();
                @endphp
                <table class="table table-bordered table-sm mb-0 align-middle">
                    <thead><tr><th>Period</th>@foreach($days as $d)<th class="text-center">{{ $d }}</th>@endforeach</tr></thead>
                    <tbody>
                    @foreach($periods as $p)
                        <tr class="{{ $p->is_break ? 'table-light' : '' }}">
                            <td class="small text-nowrap"><strong>{{ $p->name }}</strong><div class="text-muted" style="font-size:0.72rem;">{{ substr($p->start_time,0,5) }}–{{ substr($p->end_time,0,5) }}</div></td>
                            @if($p->is_break)
                                <td colspan="5" class="text-center text-muted small fst-italic">Break Period</td>
                            @else
                                @foreach($days as $dNum => $dName)
                                    @php $slot = $entryMap[$dNum.'_'.$p->id] ?? null; @endphp
                                    <td class="small text-center">
                                        @if($slot)
                                            <div class="fw-semibold">{{ $slot->subject->short_name ?? $slot->subject->name }}</div>
                                            <div class="text-muted" style="font-size:0.74rem;">{{ $slot->teacher->surname }} {{ $slot->classroom ? '· '.$slot->classroom->room_code : '' }}</div>
                                            @can('academics.manage')
                                                <form action="{{ route('academics.timetables.entries.destroy', $slot) }}" method="POST" class="d-inline no-print">
                                                    @csrf @method('DELETE')
                                                    <button class="btn btn-link btn-sm text-danger p-0" style="font-size:0.7rem;">Remove</button>
                                                </form>
                                            @endcan
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if($selectedTeacherId)
        <div class="sms-card">
            <div class="sms-card-header">Teacher Individual Schedule</div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Day</th><th>Period</th><th>Class</th><th>Subject</th><th>Room</th></tr></thead>
                <tbody>
                @forelse($teacherEntries as $te)
                    <tr><td>{{ $days[$te->day_of_week] ?? $te->day_of_week }}</td><td>{{ $te->period->name }}</td><td class="fw-semibold">{{ $te->timetable->schoolClass->name }}</td><td>{{ $te->subject->name }}</td><td>{{ $te->classroom?->room_code ?? '—' }}</td></tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">No lessons assigned for this teacher.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @endif
    </div>

    @can('academics.manage')
    <div class="col-lg-4 no-print">
        <div class="sms-card">
            <div class="sms-card-header">Schedule Lesson Slot</div>
            <div class="p-3">
                <form action="{{ route('academics.timetables.entries.store') }}" method="POST" class="row g-2">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                    <input type="hidden" name="term_id" value="{{ $activeTerm?->id }}">
                    <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
                    <div class="col-6">
                        <label class="small fw-medium">Day</label>
                        <select name="day_of_week" class="form-select form-select-sm">@foreach($days as $n => $d)<option value="{{ $n }}">{{ $d }}</option>@endforeach</select>
                    </div>
                    <div class="col-6">
                        <label class="small fw-medium">Period</label>
                        <select name="period_id" class="form-select form-select-sm">@foreach($periods->where('is_break', false) as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
                    </div>
                    <div class="col-12"><label class="small fw-medium">Subject</label><select name="subject_id" class="form-select form-select-sm">@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                    <div class="col-12"><label class="small fw-medium">Teacher</label><select name="teacher_id" class="form-select form-select-sm">@foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->full_name }}</option>@endforeach</select></div>
                    <div class="col-12"><label class="small fw-medium">Classroom / Lab</label><select name="classroom_id" class="form-select form-select-sm"><option value="">None</option>@foreach($classrooms as $rm)<option value="{{ $rm->id }}">{{ $rm->name }}</option>@endforeach</select></div>
                    <div class="col-12 form-check ms-2"><input type="checkbox" name="is_double_period" value="1" class="form-check-input" id="dblPer"><label for="dblPer" class="form-check-label small">Double Period</label></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Assign Slot</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>
@endsection
