@extends('layouts.app')

@section('title', 'Academic Structure')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">Configurable Academic Organization</h4>
        <div class="text-muted small">Manage academic years, terms, educational levels (KG–SHS + custom), classes, streams, departments, SHS programmes, subjects, calendars, and progression rules.</div>
    </div>
</div>

<ul class="nav nav-tabs mb-3 flex-nowrap overflow-auto">
    @foreach([
        'years' => 'Years & Terms',
        'levels' => 'Levels, Classes & Arms',
        'departments' => 'Departments',
        'programmes' => 'SHS Programmes & Combinations',
        'subjects' => 'Subjects',
        'calendar' => 'Calendars, Rooms & Periods',
        'rules' => 'Promotion & Graduation Rules',
    ] as $key => $label)
        <li class="nav-item">
            <a class="nav-link text-nowrap {{ $tab === $key ? 'active fw-semibold' : '' }}" href="{{ route('academic.structure.index', ['tab' => $key]) }}">{{ $label }}</a>
        </li>
    @endforeach
</ul>

@if($tab === 'years')
<div class="row g-3">
    <div class="col-lg-7">
        <div class="sms-card">
            <div class="sms-card-header">Academic Years &amp; Terms</div>
            <div class="p-3">
                @foreach($academicYears as $year)
                    <div class="border rounded p-3 mb-3 {{ $year->is_current ? 'border-primary bg-light' : '' }}">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <strong>{{ $year->name }}</strong> <code>{{ $year->code }}</code>
                                <div class="small text-muted">{{ $year->start_date->format('d M Y') }} – {{ $year->end_date->format('d M Y') }}</div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                @if($year->is_current)
                                    <span class="badge bg-success">Current Year</span>
                                @else
                                    @can('academic_structure.manage')
                                        <form action="{{ route('academic.structure.years.activate', $year) }}" method="POST">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-primary">Set Active</button>
                                        </form>
                                    @endcan
                                @endif
                            </div>
                        </div>
                        <table class="table table-sm mb-0 bg-white">
                            <thead><tr><th>Term</th><th>Dates</th><th>Reopening</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                            @foreach($year->terms as $term)
                                <tr>
                                    <td class="fw-medium">{{ $term->name }}</td>
                                    <td class="small">{{ $term->start_date->format('d M') }} – {{ $term->end_date->format('d M Y') }}</td>
                                    <td class="small">{{ $term->next_reopening_date?->format('d M Y') ?? '—' }}</td>
                                    <td><span class="badge {{ $term->is_current ? 'bg-success' : 'bg-secondary' }}">{{ $term->is_current ? 'Current' : ucfirst($term->status) }}</span></td>
                                    <td class="text-end">
                                        @if(!$term->is_current)
                                            @can('academic_structure.manage')
                                                <form action="{{ route('academic.structure.terms.activate', $term) }}" method="POST">
                                                    @csrf
                                                    <button class="btn btn-xs btn-outline-primary py-0 px-2 small">Activate</button>
                                                </form>
                                            @endcan
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    @can('academic_structure.manage')
    <div class="col-lg-5 d-flex flex-column gap-3">
        <div class="sms-card">
            <div class="sms-card-header">Add Academic Year</div>
            <div class="p-3">
                <form action="{{ route('academic.structure.years.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-md-7"><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. 2027/2028 Academic Year" required></div>
                    <div class="col-md-5"><input type="text" name="code" class="form-control form-control-sm" placeholder="2027-2028" required></div>
                    <div class="col-md-6"><label class="small text-muted">Start Date</label><input type="date" name="start_date" class="form-control form-control-sm" required></div>
                    <div class="col-md-6"><label class="small text-muted">End Date</label><input type="date" name="end_date" class="form-control form-control-sm" required></div>
                    <div class="col-12 form-check ms-2"><input type="checkbox" name="is_current" value="1" class="form-check-input" id="yrCurr"><label for="yrCurr" class="form-check-label small">Set as current year</label></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Create Academic Year</button></div>
                </form>
            </div>
        </div>
        <div class="sms-card">
            <div class="sms-card-header">Add Term / Semester</div>
            <div class="p-3">
                <form action="{{ route('academic.structure.terms.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12">
                        <select name="academic_year_id" class="form-select form-select-sm" required>
                            @foreach($academicYears as $yr)<option value="{{ $yr->id }}">{{ $yr->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-8"><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. First Term" required></div>
                    <div class="col-md-4"><input type="number" name="term_number" class="form-control form-control-sm" placeholder="No. (1-3)" min="1" max="6" required></div>
                    <div class="col-md-6"><label class="small text-muted">Start</label><input type="date" name="start_date" class="form-control form-control-sm" required></div>
                    <div class="col-md-6"><label class="small text-muted">End</label><input type="date" name="end_date" class="form-control form-control-sm" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Add Term</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>

@elseif($tab === 'levels')
<div class="row g-3">
    <div class="col-lg-8">
        @foreach($levels as $level)
            <div class="sms-card mb-3">
                <div class="sms-card-header d-flex justify-content-between align-items-center">
                    <span>{{ $level->name }} <code class="ms-1">{{ $level->code }}</code></span>
                    <span class="badge bg-primary-subtle text-primary-emphasis">Grading: {{ strtoupper($level->grading_mode) }}</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead><tr><th>Order</th><th>Class</th><th>Code</th><th>Streams / Arms</th><th>Next Class</th><th>Cap.</th></tr></thead>
                        <tbody>
                        @foreach($level->classes as $cls)
                            <tr>
                                <td>{{ $cls->sequence_order }}</td>
                                <td class="fw-semibold">{{ $cls->name }} @if($cls->is_terminal_class)<span class="badge bg-warning text-dark ms-1">Terminal</span>@endif</td>
                                <td><code>{{ $cls->code }}</code></td>
                                <td>
                                    @foreach($cls->streams as $st)
                                        <span class="badge bg-light text-dark border">{{ $st->name }}@if($st->programme) ({{ $st->programme->code }})@endif</span>
                                    @endforeach
                                </td>
                                <td class="small text-muted">{{ $cls->nextClass?->name ?? 'Graduation' }}</td>
                                <td>{{ $cls->capacity }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
    @can('academic_structure.manage')
    <div class="col-lg-4 d-flex flex-column gap-3">
        <div class="sms-card">
            <div class="sms-card-header">Add Educational Level (No Code Changes)</div>
            <div class="p-3">
                <form action="{{ route('academic.structure.levels.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-8"><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Creche / Pre-School" required></div>
                    <div class="col-4"><input type="text" name="code" class="form-control form-control-sm" placeholder="CRE" required></div>
                    <div class="col-6">
                        <select name="category" class="form-select form-select-sm">
                            <option value="custom">Custom</option><option value="kindergarten">Kindergarten</option>
                            <option value="primary">Primary</option><option value="jhs">JHS</option><option value="shs">SHS</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <select name="grading_mode" class="form-select form-select-sm">
                            <option value="competency">Competency</option><option value="numerical">Numerical</option>
                            <option value="bece">BECE</option><option value="wassce">WASSCE</option><option value="custom">Custom</option>
                        </select>
                    </div>
                    <div class="col-6"><input type="number" name="sort_order" class="form-control form-control-sm" placeholder="Sort Order" value="5" required></div>
                    <div class="col-6 form-check pt-1 ps-4"><input type="checkbox" name="has_programmes" value="1" class="form-check-input" id="hasProg"><label for="hasProg" class="form-check-label small">Has Programmes</label></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Add Educational Level</button></div>
                </form>
            </div>
        </div>
        <div class="sms-card">
            <div class="sms-card-header">Add Class</div>
            <div class="p-3">
                <form action="{{ route('academic.structure.classes.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12">
                        <select name="educational_level_id" class="form-select form-select-sm" required>
                            @foreach($levels as $lvl)<option value="{{ $lvl->id }}">{{ $lvl->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-7"><input type="text" name="name" class="form-control form-control-sm" placeholder="Class Name" required></div>
                    <div class="col-5"><input type="text" name="code" class="form-control form-control-sm" placeholder="Code" required></div>
                    <div class="col-6"><input type="number" name="sequence_order" class="form-control form-control-sm" placeholder="Order" value="15" required></div>
                    <div class="col-6"><input type="number" name="capacity" class="form-control form-control-sm" placeholder="Capacity" value="40" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Add Class</button></div>
                </form>
            </div>
        </div>
        <div class="sms-card">
            <div class="sms-card-header">Add Stream / Class Arm</div>
            <div class="p-3">
                <form action="{{ route('academic.structure.streams.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12">
                        <select name="class_id" class="form-select form-select-sm" required>
                            @foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-7"><input type="text" name="name" class="form-control form-control-sm" placeholder="Arm C" required></div>
                    <div class="col-5"><input type="text" name="code" class="form-control form-control-sm" placeholder="P1-C" required></div>
                    <div class="col-6">
                        <select name="programme_id" class="form-select form-select-sm">
                            <option value="">No Programme</option>
                            @foreach($programmes as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-6"><input type="number" name="capacity" class="form-control form-control-sm" value="35" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Add Class Arm</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>

@elseif($tab === 'departments')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="sms-card">
            <div class="sms-card-header">Institutional Departments</div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Code</th><th>Name</th><th>Type</th><th>Description</th></tr></thead>
                <tbody>
                @foreach($departments as $dept)
                    <tr><td><code>{{ $dept->code }}</code></td><td class="fw-semibold">{{ $dept->name }}</td><td><span class="badge bg-light text-dark border">{{ ucfirst($dept->type) }}</span></td><td class="small text-muted">{{ $dept->description }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @can('academic_structure.manage')
    <div class="col-lg-4">
        <div class="sms-card">
            <div class="sms-card-header">Add Department</div>
            <div class="p-3">
                <form action="{{ route('academic.structure.departments.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-8"><input type="text" name="name" class="form-control form-control-sm" placeholder="Department Name" required></div>
                    <div class="col-4"><input type="text" name="code" class="form-control form-control-sm" placeholder="Code" required></div>
                    <div class="col-12">
                        <select name="type" class="form-select form-select-sm">
                            <option value="academic">Academic</option><option value="administrative">Administrative</option><option value="support">Support</option>
                        </select>
                    </div>
                    <div class="col-12"><input type="text" name="description" class="form-control form-control-sm" placeholder="Description"></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Add Department</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>

@elseif($tab === 'programmes')
<div class="row g-3">
    <div class="col-lg-8">
        @foreach($programmes as $prog)
            <div class="sms-card mb-3">
                <div class="sms-card-header d-flex justify-content-between align-items-center">
                    <span>{{ $prog->name }} <code class="ms-1">{{ $prog->code }}</code></span>
                    <span class="badge bg-light text-dark border">{{ $prog->educationalLevel->name }}</span>
                </div>
                <div class="p-3">
                    <div class="mb-2">
                        @forelse($prog->subjects as $subj)
                            <span class="badge {{ $subj->pivot->is_core ? 'bg-primary' : 'bg-info text-dark' }} mb-1">
                                {{ $subj->name }} ({{ $subj->pivot->is_core ? 'Core' : 'Elective' }})
                            </span>
                        @empty
                            <span class="small text-muted">No subjects mapped yet.</span>
                        @endforelse
                    </div>
                    @can('academic_structure.manage')
                        <form action="{{ route('academic.structure.programmes.subjects', $prog) }}" method="POST" class="border-top pt-2 mt-2 row g-2">
                            @csrf @method('PUT')
                            <div class="col-md-5">
                                <label class="small fw-semibold">Core Subjects</label>
                                <select name="core_subject_ids[]" class="form-select form-select-sm" multiple size="4">
                                    @foreach($subjects as $s)
                                        <option value="{{ $s->id }}" {{ $prog->subjects->where('id', $s->id)->where('pivot.is_core', true)->isNotEmpty() ? 'selected' : '' }}>{{ $s->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="small fw-semibold">Elective Subjects</label>
                                <select name="elective_subject_ids[]" class="form-select form-select-sm" multiple size="4">
                                    @foreach($subjects as $s)
                                        <option value="{{ $s->id }}" {{ $prog->subjects->where('id', $s->id)->where('pivot.is_core', false)->isNotEmpty() ? 'selected' : '' }}>{{ $s->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button class="btn btn-sm btn-outline-primary w-100">Save Combo</button>
                            </div>
                        </form>
                    @endcan
                </div>
            </div>
        @endforeach
    </div>
    @can('academic_structure.manage')
    <div class="col-lg-4">
        <div class="sms-card">
            <div class="sms-card-header">Add SHS / Custom Programme</div>
            <div class="p-3">
                <form action="{{ route('academic.structure.programmes.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12">
                        <select name="educational_level_id" class="form-select form-select-sm" required>
                            @foreach($levels as $lvl)<option value="{{ $lvl->id }}" {{ $lvl->has_programmes ? 'selected' : '' }}>{{ $lvl->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-8"><input type="text" name="name" class="form-control form-control-sm" placeholder="Programme Name" required></div>
                    <div class="col-4"><input type="text" name="code" class="form-control form-control-sm" placeholder="Code" required></div>
                    <div class="col-12"><input type="text" name="description" class="form-control form-control-sm" placeholder="Description"></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Create Programme</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>

@elseif($tab === 'subjects')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="sms-card">
            <div class="sms-card-header">Institutional Subjects Catalog</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Code</th><th>Subject Name</th><th>Category</th><th>Department</th><th>Type</th></tr></thead>
                    <tbody>
                    @foreach($subjects as $s)
                        <tr>
                            <td><code>{{ $s->code }}</code></td>
                            <td class="fw-semibold">{{ $s->name }}</td>
                            <td class="small">{{ $s->category?->name }}</td>
                            <td class="small">{{ $s->department?->name ?? '—' }}</td>
                            <td><span class="badge {{ $s->is_elective ? 'bg-info text-dark' : 'bg-primary' }}">{{ $s->is_elective ? 'Elective' : 'Core' }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @can('academic_structure.manage')
    <div class="col-lg-4">
        <div class="sms-card">
            <div class="sms-card-header">Add Subject</div>
            <div class="p-3">
                <form action="{{ route('academic.structure.subjects.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-8"><input type="text" name="name" class="form-control form-control-sm" placeholder="Subject Name" required></div>
                    <div class="col-4"><input type="text" name="code" class="form-control form-control-sm" placeholder="Code" required></div>
                    <div class="col-6"><input type="text" name="short_name" class="form-control form-control-sm" placeholder="Short Name"></div>
                    <div class="col-6">
                        <select name="subject_category_id" class="form-select form-select-sm" required>
                            @foreach($subjectCategories as $cat)<option value="{{ $cat->id }}">{{ $cat->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <select name="department_id" class="form-select form-select-sm">
                            <option value="">Select Department</option>
                            @foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-12 form-check ms-2"><input type="checkbox" name="is_elective" value="1" class="form-check-input" id="isElec"><label for="isElec" class="form-check-label small">Elective Subject</label></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Add Subject</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>

@elseif($tab === 'calendar')
<div class="row g-3">
    <div class="col-lg-7">
        <div class="sms-card mb-3">
            <div class="sms-card-header">School Academic Calendar</div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Event</th><th>Type</th><th>Dates</th></tr></thead>
                <tbody>
                @foreach($calendars as $cal)
                    <tr><td class="fw-semibold">{{ $cal->title }}</td><td><span class="badge bg-primary-subtle text-primary-emphasis">{{ strtoupper($cal->event_type) }}</span></td><td class="small">{{ $cal->start_date->format('d M Y') }} – {{ $cal->end_date->format('d M Y') }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="sms-card">
            <div class="sms-card-header">Classrooms &amp; Venues</div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Code</th><th>Name</th><th>Type</th><th>Capacity</th></tr></thead>
                <tbody>
                @foreach($classrooms as $rm)
                    <tr><td><code>{{ $rm->room_code }}</code></td><td>{{ $rm->name }}</td><td>{{ strtoupper($rm->room_type) }}</td><td>{{ $rm->capacity }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @can('academic_structure.manage')
    <div class="col-lg-5 d-flex flex-column gap-3">
        <div class="sms-card">
            <div class="sms-card-header">Add Calendar Event</div>
            <div class="p-3">
                <form action="{{ route('academic.structure.calendars.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12"><select name="academic_year_id" class="form-select form-select-sm">@foreach($academicYears as $yr)<option value="{{ $yr->id }}">{{ $yr->name }}</option>@endforeach</select></div>
                    <div class="col-8"><input type="text" name="title" class="form-control form-control-sm" placeholder="Event Title" required></div>
                    <div class="col-4">
                        <select name="event_type" class="form-select form-select-sm">
                            <option value="holiday">Holiday</option><option value="exam">Exam</option><option value="midterm">Midterm</option><option value="pta">PTA</option><option value="sports">Sports</option><option value="vacation">Vacation</option><option value="other">Other</option>
                        </select>
                    </div>
                    <div class="col-6"><input type="date" name="start_date" class="form-control form-control-sm" required></div>
                    <div class="col-6"><input type="date" name="end_date" class="form-control form-control-sm" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Add Event</button></div>
                </form>
            </div>
        </div>
        <div class="sms-card">
            <div class="sms-card-header">Add Classroom / Lab</div>
            <div class="p-3">
                <form action="{{ route('academic.structure.classrooms.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-8"><input type="text" name="name" class="form-control form-control-sm" placeholder="Room Name" required></div>
                    <div class="col-4"><input type="text" name="room_code" class="form-control form-control-sm" placeholder="RM-102" required></div>
                    <div class="col-6">
                        <select name="room_type" class="form-select form-select-sm">
                            <option value="classroom">Classroom</option><option value="lab">Science Lab</option><option value="ict">ICT Lab</option><option value="library">Library</option><option value="hall">Hall</option>
                        </select>
                    </div>
                    <div class="col-6"><input type="number" name="capacity" class="form-control form-control-sm" value="40" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Add Classroom</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>

@elseif($tab === 'rules')
<div class="row g-3">
    <div class="col-lg-6">
        <div class="sms-card mb-3">
            <div class="sms-card-header">Promotion Rules by Level</div>
            <div class="p-3">
                @foreach($promotionRules as $rule)
                    <div class="border rounded p-2 mb-2">
                        <div class="fw-semibold">{{ $rule->name }} <span class="badge bg-light text-dark border">{{ $rule->educationalLevel->name }}</span></div>
                        <div class="small text-muted">Min Avg: {{ $rule->min_average_score }}% &middot; Min Attendance: {{ $rule->min_attendance_percent }}% &middot; Max Failed: {{ $rule->max_failed_subjects }}</div>
                    </div>
                @endforeach
                @can('academic_structure.manage')
                <form action="{{ route('academic.structure.promotion-rules.store') }}" method="POST" class="row g-2 mt-2 border-top pt-2">
                    @csrf
                    <div class="col-6"><select name="educational_level_id" class="form-select form-select-sm">@foreach($levels as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select></div>
                    <div class="col-6"><input type="text" name="name" class="form-control form-control-sm" placeholder="Rule Name" required></div>
                    <div class="col-4"><input type="number" step="0.1" name="min_average_score" class="form-control form-control-sm" placeholder="Min Avg %" value="50"></div>
                    <div class="col-4"><input type="number" step="0.1" name="min_attendance_percent" class="form-control form-control-sm" placeholder="Att %" value="75"></div>
                    <div class="col-4"><input type="number" name="max_failed_subjects" class="form-control form-control-sm" placeholder="Max Fail" value="2"></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Add Promotion Rule</button></div>
                </form>
                @endcan
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="sms-card">
            <div class="sms-card-header">Graduation Requirements</div>
            <div class="p-3">
                @foreach($graduationRequirements as $req)
                    <div class="border rounded p-2 mb-2">
                        <div class="fw-semibold">{{ $req->name }}</div>
                        <div class="small text-muted">Level: {{ $req->educationalLevel->name }} &middot; Min Avg: {{ $req->min_overall_average }}% &middot; Fee Clear: {{ $req->require_fee_clearance ? 'Yes' : 'No' }}</div>
                    </div>
                @endforeach
                @can('academic_structure.manage')
                <form action="{{ route('academic.structure.graduation-requirements.store') }}" method="POST" class="row g-2 mt-2 border-top pt-2">
                    @csrf
                    <div class="col-6"><select name="educational_level_id" class="form-select form-select-sm">@foreach($levels as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select></div>
                    <div class="col-6"><input type="text" name="name" class="form-control form-control-sm" placeholder="Requirement Title" required></div>
                    <div class="col-6"><input type="number" step="0.1" name="min_overall_average" class="form-control form-control-sm" value="50"></div>
                    <div class="col-6"><input type="number" step="0.1" name="min_attendance_percent" class="form-control form-control-sm" value="75"></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Add Graduation Requirement</button></div>
                </form>
                @endcan
            </div>
        </div>
    </div>
</div>
@endif
@endsection
