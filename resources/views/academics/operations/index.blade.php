@extends('layouts.app')

@section('title', 'Academic Operations')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">Academic Management &amp; Teaching Operations</h4>
        <div class="text-muted small">Class subjects, teacher allocations, lesson plans, syllabus coverage, and assignments.</div>
    </div>
</div>

<ul class="nav nav-tabs mb-3">
    @foreach(['allocations' => 'Allocations & Subjects', 'lesson_plans' => 'Lesson Plans', 'schemes' => 'Schemes & Syllabus', 'assignments' => 'Assignments'] as $k => $lbl)
        <li class="nav-item"><a class="nav-link {{ $tab === $k ? 'active fw-semibold' : '' }}" href="{{ route('academics.operations.index', ['tab' => $k]) }}">{{ $lbl }}</a></li>
    @endforeach
</ul>

@if($tab === 'allocations')
<div class="row g-3">
    <div class="col-lg-7">
        <div class="sms-card mb-3">
            <div class="sms-card-header">Class Subjects ({{ $activeYear?->name }})</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Class</th><th>Subject</th><th>Programme</th><th>Periods/Wk</th></tr></thead>
                    <tbody>
                    @forelse($classSubjects as $cs)
                        <tr><td class="fw-semibold">{{ $cs->schoolClass->name }}</td><td>{{ $cs->subject->name }}</td><td class="small">{{ $cs->programme?->name ?? 'All' }}</td><td>{{ $cs->periods_per_week }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No class subjects configured yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="sms-card mb-3">
            <div class="sms-card-header">Class Teachers</div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Class</th><th>Stream</th><th>Teacher</th></tr></thead>
                <tbody>
                @forelse($classTeachers as $ct)
                    <tr><td class="fw-semibold">{{ $ct->schoolClass->name }}</td><td>{{ $ct->stream?->name ?? 'Main' }}</td><td>{{ $ct->staff->full_name }}</td></tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-3">No class teachers assigned yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="sms-card">
            <div class="sms-card-header">Subject Teacher Assignments</div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Class</th><th>Subject</th><th>Teacher</th></tr></thead>
                <tbody>
                @forelse($subjectAssignments as $sa)
                    <tr><td>{{ $sa->schoolClass->name }}</td><td class="fw-semibold">{{ $sa->subject->name }}</td><td>{{ $sa->staff->full_name }}</td></tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-3">No subject teachers assigned yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @can('academics.manage')
    <div class="col-lg-5 d-flex flex-column gap-3">
        <div class="sms-card">
            <div class="sms-card-header">Assign Subject to Class</div>
            <div class="p-3">
                <form action="{{ route('academics.operations.class-subjects.store') }}" method="POST" class="row g-2">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                    <div class="col-6"><select name="class_id" class="form-select form-select-sm">@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div class="col-6"><select name="subject_id" class="form-select form-select-sm">@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                    <div class="col-8"><select name="programme_id" class="form-select form-select-sm"><option value="">All Programmes</option>@foreach($programmes as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
                    <div class="col-4"><input type="number" name="periods_per_week" class="form-control form-control-sm" value="4" min="1"></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Save Class Subject</button></div>
                </form>
            </div>
        </div>
        <div class="sms-card">
            <div class="sms-card-header">Assign Class Teacher</div>
            <div class="p-3">
                <form action="{{ route('academics.operations.class-teachers.store') }}" method="POST" class="row g-2">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                    <div class="col-6"><select name="class_id" class="form-select form-select-sm">@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div class="col-6"><select name="staff_id" class="form-select form-select-sm">@foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->full_name }}</option>@endforeach</select></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Assign Class Teacher</button></div>
                </form>
            </div>
        </div>
        <div class="sms-card">
            <div class="sms-card-header">Assign Subject Teacher</div>
            <div class="p-3">
                <form action="{{ route('academics.operations.subject-teachers.store') }}" method="POST" class="row g-2">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                    <div class="col-4"><select name="class_id" class="form-select form-select-sm">@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div class="col-4"><select name="subject_id" class="form-select form-select-sm">@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                    <div class="col-4"><select name="staff_id" class="form-select form-select-sm">@foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->full_name }}</option>@endforeach</select></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Assign Subject Teacher</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>

@elseif($tab === 'lesson_plans')
<div class="row g-3">
    <div class="col-lg-7">
        <div class="sms-card">
            <div class="sms-card-header">Submitted Lesson Plans</div>
            <div class="p-3">
                @forelse($lessonPlans as $lp)
                    <div class="border rounded p-2 mb-2 small">
                        <div class="d-flex justify-content-between">
                            <strong>Week {{ $lp->week_number }}: {{ $lp->topic }}</strong>
                            <span class="badge {{ $lp->status === 'approved' ? 'bg-success' : ($lp->status === 'revision_required' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ strtoupper($lp->status) }}</span>
                        </div>
                        <div class="text-muted">{{ $lp->schoolClass->name }} &middot; {{ $lp->subject->name }} &middot; By {{ $lp->teacher->full_name }}</div>
                        <div class="mt-1">{{ $lp->objectives }}</div>
                        @can('academics.manage')
                            @if($lp->status === 'submitted')
                                <form action="{{ route('academics.operations.lesson-plans.review', $lp) }}" method="POST" class="d-flex gap-2 mt-2">
                                    @csrf
                                    <input type="text" name="review_notes" class="form-control form-control-sm" placeholder="Review note...">
                                    <button name="status" value="approved" class="btn btn-sm btn-success">Approve</button>
                                    <button name="status" value="revision_required" class="btn btn-sm btn-outline-danger">Return</button>
                                </form>
                            @endif
                        @endcan
                    </div>
                @empty
                    <div class="text-muted small">No lesson plans submitted yet.</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="sms-card">
            <div class="sms-card-header">Submit Lesson Plan</div>
            <div class="p-3">
                <form action="{{ route('academics.operations.lesson-plans.store') }}" method="POST" class="row g-2">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                    <input type="hidden" name="term_id" value="{{ $activeTerm?->id }}">
                    @if(!$staffProfile)<div class="col-12"><select name="teacher_id" class="form-select form-select-sm" required>@foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->full_name }}</option>@endforeach</select></div>@endif
                    <div class="col-6"><select name="class_id" class="form-select form-select-sm">@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div class="col-6"><select name="subject_id" class="form-select form-select-sm">@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                    <div class="col-4"><input type="number" name="week_number" class="form-control form-control-sm" placeholder="Week" min="1" value="1" required></div>
                    <div class="col-8"><input type="text" name="topic" class="form-control form-control-sm" placeholder="Lesson Topic" required></div>
                    <div class="col-12"><textarea name="objectives" rows="2" class="form-control form-control-sm" placeholder="Learning Objectives" required></textarea></div>
                    <div class="col-12"><textarea name="activities" rows="2" class="form-control form-control-sm" placeholder="Teaching & Learning Activities" required></textarea></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Submit Lesson Plan</button></div>
                </form>
            </div>
        </div>
    </div>
</div>

@elseif($tab === 'schemes')
<div class="row g-3">
    <div class="col-lg-7">
        @forelse($schemes as $sc)
            <div class="sms-card mb-3">
                <div class="sms-card-header">{{ $sc->title }} ({{ $sc->schoolClass->name }} &middot; {{ $sc->subject->name }})</div>
                <div class="p-3">
                    @foreach($sc->coverageItems as $cov)
                        <form action="{{ route('academics.operations.coverage.update', $cov) }}" method="POST" class="row g-1 align-items-center border-bottom py-1 small">
                            @csrf
                            <div class="col-5">Wk {{ $cov->planned_week }}: <strong>{{ $cov->topic_name }}</strong></div>
                            <div class="col-3"><input type="number" name="coverage_percent" value="{{ $cov->coverage_percent }}" min="0" max="100" class="form-control form-control-sm"></div>
                            <div class="col-4"><button class="btn btn-sm btn-outline-primary w-100">Update %</button></div>
                        </form>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="sms-card p-3 text-muted small">No schemes of work created yet.</div>
        @endforelse
    </div>
    <div class="col-lg-5">
        <div class="sms-card">
            <div class="sms-card-header">New Scheme of Work &amp; Syllabus Tracker</div>
            <div class="p-3">
                <form action="{{ route('academics.operations.schemes.store') }}" method="POST" class="row g-2">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                    <input type="hidden" name="term_id" value="{{ $activeTerm?->id }}">
                    @if(!$staffProfile)<div class="col-12"><select name="teacher_id" class="form-select form-select-sm" required>@foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->full_name }}</option>@endforeach</select></div>@endif
                    <div class="col-6"><select name="class_id" class="form-select form-select-sm">@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div class="col-6"><select name="subject_id" class="form-select form-select-sm">@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                    <div class="col-12"><input type="text" name="title" class="form-control form-control-sm" placeholder="Scheme Title" required></div>
                    <div class="col-12"><textarea name="topics_text" rows="4" class="form-control form-control-sm" placeholder="One topic per line..." required></textarea></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Create Scheme &amp; Tracker</button></div>
                </form>
            </div>
        </div>
    </div>
</div>

@elseif($tab === 'assignments')
<div class="row g-3">
    <div class="col-lg-7">
        <div class="sms-card">
            <div class="sms-card-header">Published Class Assignments</div>
            <div class="p-3">
                @forelse($assignments as $as)
                    <div class="border rounded p-2 mb-2 small">
                        <strong>{{ $as->title }}</strong> &middot; {{ $as->schoolClass->name }} ({{ $as->subject->name }})
                        <div class="text-muted">Due: {{ $as->due_date->format('d M Y H:i') }} &middot; Max Score: {{ $as->max_score }}</div>
                    </div>
                @empty
                    <div class="text-muted small">No assignments published yet.</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="sms-card">
            <div class="sms-card-header">Publish Homework / Assignment</div>
            <div class="p-3">
                <form action="{{ route('academics.operations.assignments.store') }}" method="POST" class="row g-2">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                    <input type="hidden" name="term_id" value="{{ $activeTerm?->id }}">
                    @if(!$staffProfile)<div class="col-12"><select name="teacher_id" class="form-select form-select-sm" required>@foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->full_name }}</option>@endforeach</select></div>@endif
                    <div class="col-6"><select name="class_id" class="form-select form-select-sm">@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div class="col-6"><select name="subject_id" class="form-select form-select-sm">@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                    <div class="col-12"><input type="text" name="title" class="form-control form-control-sm" placeholder="Assignment Title" required></div>
                    <div class="col-6"><input type="number" name="max_score" class="form-control form-control-sm" value="20" required></div>
                    <div class="col-6"><input type="datetime-local" name="due_date" class="form-control form-control-sm" required></div>
                    <div class="col-12"><textarea name="instructions" rows="2" class="form-control form-control-sm" placeholder="Instructions..." required></textarea></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Publish Assignment</button></div>
                </form>
            </div>
        </div>
    </div>
</div>
@endif
@endsection
