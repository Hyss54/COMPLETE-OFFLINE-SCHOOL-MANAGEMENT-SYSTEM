@extends('layouts.app')

@section('title', $staff->full_name . ' — Staff Profile')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">{{ $staff->full_name }}</h4>
        <div class="small text-muted"><code>{{ $staff->staff_id_number }}</code> &middot; {{ $staff->position->title }} &middot; {{ $staff->department?->name ?? 'General' }}</div>
    </div>
    <a href="{{ route('hr.index') }}" class="btn btn-sm btn-outline-secondary">Back to Staff</a>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="sms-card mb-3">
            <div class="sms-card-header">Qualifications</div>
            <div class="p-3">
                @foreach($staff->qualifications as $q)
                    <div class="border-bottom py-1 small"><strong>{{ $q->qualification_title }}</strong> — {{ $q->institution }} ({{ $q->year_obtained }})</div>
                @endforeach
                @can('hr.manage')
                <form action="{{ route('hr.qualifications.store', $staff) }}" method="POST" class="row g-2 mt-2">
                    @csrf
                    <div class="col-6"><input type="text" name="qualification_title" class="form-control form-control-sm" placeholder="Degree / Cert" required></div>
                    <div class="col-4"><input type="text" name="institution" class="form-control form-control-sm" placeholder="Institution" required></div>
                    <div class="col-2"><input type="number" name="year_obtained" class="form-control form-control-sm" placeholder="Year"></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Add Qualification</button></div>
                </form>
                @endcan
            </div>
        </div>

        <div class="sms-card">
            <div class="sms-card-header">Private Staff Documents</div>
            <div class="p-3">
                @foreach($staff->documents as $doc)
                    <div class="d-flex justify-content-between border-bottom py-1 small"><span>{{ $doc->document_type }}: {{ $doc->title }}</span><a href="{{ route('hr.documents.download', $doc) }}" target="_blank">Open</a></div>
                @endforeach
                @can('hr.manage')
                <form action="{{ route('hr.documents.store', $staff) }}" method="POST" enctype="multipart/form-data" class="row g-2 mt-2">
                    @csrf
                    <div class="col-5"><input type="text" name="document_type" class="form-control form-control-sm" placeholder="Contract/Cert" required></div>
                    <div class="col-7"><input type="text" name="title" class="form-control form-control-sm" placeholder="Document Title" required></div>
                    <div class="col-12"><input type="file" name="document" class="form-control form-control-sm" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Upload Document</button></div>
                </form>
                @endcan
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="sms-card mb-3">
            <div class="sms-card-header">Performance Appraisals</div>
            <div class="p-3">
                @foreach($staff->appraisals as $ap)
                    <div class="border-bottom py-1 small"><strong>{{ $ap->academicYear->name }}:</strong> {{ $ap->rating_score }}/100 — {{ $ap->strengths }}</div>
                @endforeach
                @can('hr.manage')
                <form action="{{ route('hr.appraisals.store', $staff) }}" method="POST" class="row g-2 mt-2">
                    @csrf
                    <div class="col-5"><select name="academic_year_id" class="form-select form-select-sm">@foreach($academicYears as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach</select></div>
                    <div class="col-4"><input type="date" name="appraisal_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm"></div>
                    <div class="col-3"><input type="number" step="0.1" name="rating_score" class="form-control form-control-sm" placeholder="Score" required></div>
                    <div class="col-12"><input type="text" name="strengths" class="form-control form-control-sm" placeholder="Strengths & notes"></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Record Appraisal</button></div>
                </form>
                @endcan
            </div>
        </div>
    </div>
</div>
@endsection
