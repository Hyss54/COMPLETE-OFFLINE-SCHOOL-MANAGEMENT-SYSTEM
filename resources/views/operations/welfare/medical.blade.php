@extends('layouts.app')

@section('title', 'Restricted Medical & Sickbay Records')

@section('content')
<div class="alert alert-info py-2 small"><i class="bi bi-shield-lock-fill me-1"></i> <strong>Confidential Medical Portal:</strong> Restricted strictly to authorized School Nurse and medical personnel.</div>
<h4 class="fw-bold mb-3" style="color:var(--sms-navy-900);">Student Health &amp; Sickbay Management</h4>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="sms-card">
            <div class="sms-card-header">Clinic Visits, Allergies &amp; Medication Logs</div>
            <div class="p-3">
                @forelse($records as $rec)
                    <div class="border rounded p-2 mb-2 small">
                        <div class="d-flex justify-content-between">
                            <strong>{{ $rec->student->full_name }} ({{ $rec->student->currentClass->name }})</strong>
                            <span class="badge bg-danger-subtle text-danger-emphasis">{{ strtoupper(str_replace('_',' ',$rec->record_type)) }}</span>
                        </div>
                        <div class="text-muted">{{ $rec->visit_date->format('d M Y') }} {{ $rec->blood_group ? "· Blood: {$rec->blood_group}" : '' }}</div>
                        @if($rec->allergies)<div><strong>Allergies:</strong> {{ $rec->allergies }}</div>@endif
                        @if($rec->symptoms)<div><strong>Symptoms:</strong> {{ $rec->symptoms }}</div>@endif
                        @if($rec->medication_given)<div><strong>Medication:</strong> {{ $rec->medication_given }}</div>@endif
                    </div>
                @empty
                    <div class="text-muted small">No medical records entered yet.</div>
                @endforelse
            </div>
        </div>
    </div>
    @can('medical.manage')
    <div class="col-lg-4">
        <div class="sms-card">
            <div class="sms-card-header">Record Health / Clinic Visit</div>
            <div class="p-3">
                <form action="{{ route('welfare.medical.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12"><select name="student_id" class="form-select form-select-sm">@foreach($students as $st)<option value="{{ $st->id }}">{{ $st->student_id_number }} - {{ $st->full_name }}</option>@endforeach</select></div>
                    <div class="col-6"><select name="record_type" class="form-select form-select-sm"><option value="clinic_visit">Clinic Visit</option><option value="baseline_profile">Baseline Profile</option><option value="medication">Medication</option><option value="incident">Health Incident</option><option value="referral">Referral</option></select></div>
                    <div class="col-6"><input type="date" name="visit_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="col-4"><input type="text" name="blood_group" class="form-control form-control-sm" placeholder="Blood Grp"></div>
                    <div class="col-8"><input type="text" name="allergies" class="form-control form-control-sm" placeholder="Known Allergies"></div>
                    <div class="col-12"><textarea name="symptoms" rows="2" class="form-control form-control-sm" placeholder="Symptoms / Notes"></textarea></div>
                    <div class="col-12"><input type="text" name="medication_given" class="form-control form-control-sm" placeholder="Medication administered"></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Save Medical Record</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>
@endsection
