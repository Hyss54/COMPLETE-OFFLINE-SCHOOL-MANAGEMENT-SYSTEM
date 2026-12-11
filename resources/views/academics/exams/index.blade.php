@extends('layouts.app')

@section('title', 'Examinations & Grading')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">Examinations &amp; Assessment Engine</h4>
        <div class="text-muted small">Configure assessments, NaCCA 40/60, KG Competency, BECE, and WASSCE grading scales, broadsheets, and report cards.</div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="sms-card mb-3">
            <div class="sms-card-header">Examinations Schedule</div>
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0 align-middle">
                    <thead><tr><th>Examination</th><th>Level</th><th>Term</th><th>Scheme &amp; Scale</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse($examinations as $ex)
                        <tr>
                            <td class="fw-semibold">{{ $ex->name }}<div class="small text-muted">{{ $ex->start_date->format('d M') }} – {{ $ex->end_date->format('d M Y') }}</div></td>
                            <td>{{ $ex->educationalLevel->name }}</td>
                            <td class="small">{{ $ex->term->name }}</td>
                            <td class="small">{{ $ex->assessmentScheme->ca_weight_percent }}/{{ $ex->assessmentScheme->exam_weight_percent }} &middot; {{ strtoupper($ex->gradingScale->scale_type) }}</td>
                            <td><span class="badge {{ $ex->status === 'published' ? 'bg-success' : ($ex->status === 'approved' ? 'bg-primary' : 'bg-warning text-dark') }}">{{ strtoupper(str_replace('_',' ',$ex->status)) }}</span></td>
                            <td class="text-end"><a href="{{ route('academics.exams.show', $ex) }}" class="btn btn-sm btn-outline-primary">Manage</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No examinations created yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @can('exams.manage')
    <div class="col-lg-4">
        <div class="sms-card mb-3">
            <div class="sms-card-header">Create Examination</div>
            <div class="p-3">
                <form action="{{ route('academics.exams.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-6"><label class="small">Year</label><select name="academic_year_id" class="form-select form-select-sm">@foreach($academicYears as $yr)<option value="{{ $yr->id }}" {{ $yr->is_current ? 'selected' : '' }}>{{ $yr->name }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="small">Term</label><select name="term_id" class="form-select form-select-sm">@foreach($terms as $tm)<option value="{{ $tm->id }}" {{ $tm->is_current ? 'selected' : '' }}>{{ $tm->name }}</option>@endforeach</select></div>
                    <div class="col-12"><label class="small">Exam Name</label><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. First Term Examination 2026" required></div>
                    <div class="col-6"><label class="small">Level</label><select name="educational_level_id" class="form-select form-select-sm">@foreach($levels as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="small">Type</label><select name="exam_type" class="form-select form-select-sm"><option value="end_of_term">End of Term</option><option value="midterm">Mid-Term</option><option value="mock">Mock</option><option value="bece_prep">BECE Prep</option><option value="wassce_prep">WASSCE Prep</option></select></div>
                    <div class="col-12"><label class="small">Assessment Scheme</label><select name="assessment_scheme_id" class="form-select form-select-sm">@foreach($schemes as $sc)<option value="{{ $sc->id }}">{{ $sc->name }}</option>@endforeach</select></div>
                    <div class="col-12"><label class="small">Grading Scale</label><select name="grading_scale_id" class="form-select form-select-sm">@foreach($scales as $gs)<option value="{{ $gs->id }}">{{ $gs->name }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="small">Start</label><input type="date" name="start_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="small">End</label><input type="date" name="end_date" value="{{ now()->addDays(7)->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Create Examination</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>
@endsection
