@extends('layouts.app')

@section('title', $exam->name)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">{{ $exam->name }}</h4>
        <div class="small text-muted">
            {{ $exam->educationalLevel->name }} &middot; {{ $exam->academicYear->name }} ({{ $exam->term->name }})
            &middot; Status: <span class="badge bg-primary">{{ strtoupper(str_replace('_',' ',$exam->status)) }}</span>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('academics.exams.broadsheet', $exam) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-table me-1"></i> Class Broadsheet</a>
        <a href="{{ route('academics.exams.index') }}" class="btn btn-sm btn-outline-secondary">All Exams</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="sms-card mb-3">
            <div class="sms-card-header">Subject Papers &amp; Marks Entry</div>
            <table class="table table-sm mb-0 align-middle">
                <thead><tr><th>Class</th><th>Subject</th><th>Max CA/Exam</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                @forelse($exam->examSubjects as $es)
                    <tr>
                        <td class="fw-semibold">{{ $es->schoolClass->name }}</td>
                        <td>{{ $es->subject->name }}</td>
                        <td class="small">{{ $es->max_ca_score }} / {{ $es->max_exam_score }}</td>
                        <td><span class="badge {{ $es->verification_status === 'approved' ? 'bg-success' : ($es->verification_status === 'verified' ? 'bg-info text-dark' : 'bg-secondary') }}">{{ strtoupper($es->verification_status) }}</span></td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('academics.exams.marks', $es) }}" class="btn btn-sm btn-outline-primary">Marks</a>
                            @can('exams.manage')
                                @if($es->verification_status === 'entered')
                                    <form action="{{ route('academics.exams.subjects.verify', $es) }}" method="POST" class="d-inline">
                                        @csrf <button class="btn btn-sm btn-outline-success">Verify</button>
                                    </form>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">No subject papers added yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-4 d-flex flex-column gap-3">
        @can('exams.manage')
        <div class="sms-card">
            <div class="sms-card-header">Add Subject Paper</div>
            <div class="p-3">
                <form action="{{ route('academics.exams.subjects.store', $exam) }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-6"><select name="class_id" class="form-select form-select-sm">@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div class="col-6"><select name="subject_id" class="form-select form-select-sm">@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Add Subject Paper</button></div>
                </form>
            </div>
        </div>
        @endcan

        @if(auth()->user()->can('exams.manage') || auth()->user()->can('exams.approve'))
        <div class="sms-card">
            <div class="sms-card-header">Approval &amp; Publication Workflow</div>
            <div class="p-3">
                <form action="{{ route('academics.exams.approve', $exam) }}" method="POST" class="row g-2 mb-3">
                    @csrf
                    <div class="col-6">
                        <select name="stage" class="form-select form-select-sm">
                            <option value="exam_officer">Exam Officer Review</option>
                            <option value="asst_head_academic">Asst. Head Academic</option>
                            <option value="headmaster">Headmaster Final</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <select name="decision" class="form-select form-select-sm">
                            <option value="approved">Approve</option>
                            <option value="returned">Return for Edits</option>
                        </select>
                    </div>
                    <div class="col-12"><input type="text" name="comments" class="form-control form-control-sm" placeholder="Approval remarks..."></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Record Decision</button></div>
                </form>

                @can('exams.approve')
                    <form action="{{ route('academics.exams.publish', $exam) }}" method="POST" data-confirm="Publish official results and generate report cards?">
                        @csrf
                        <button class="btn btn-sm btn-success w-100"><i class="bi bi-check2-all me-1"></i> Publish Results &amp; Report Cards</button>
                    </form>
                @endcan

                @if($exam->approvals->isNotEmpty())
                    <div class="mt-3 border-top pt-2 small">
                        @foreach($exam->approvals as $ap)
                            <div class="mb-1"><strong>{{ strtoupper($ap->stage) }}</strong>: {{ strtoupper($ap->decision) }} by {{ $ap->actor->full_name }}</div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
