@extends('layouts.app')

@section('title', 'Discipline & Welfare')

@section('content')
<h4 class="fw-bold mb-3" style="color:var(--sms-navy-900);">Student Conduct &amp; Disciplinary Records</h4>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="sms-card">
            <div class="sms-card-header">Restricted Disciplinary Case Log</div>
            <div class="p-3">
                @forelse($records as $rec)
                    <div class="border rounded p-2 mb-2 small">
                        <div class="d-flex justify-content-between">
                            <strong>{{ $rec->student->full_name }} ({{ $rec->student->currentClass->name }})</strong>
                            <span class="badge {{ $rec->severity === 'critical' || $rec->severity === 'major' ? 'bg-danger' : 'bg-warning text-dark' }}">{{ strtoupper($rec->severity) }} &middot; {{ strtoupper($rec->status) }}</span>
                        </div>
                        <div class="text-muted">{{ $rec->incident_date->format('d M Y') }} &middot; {{ $rec->category }}</div>
                        <p class="mb-1 mt-1">{{ $rec->description }}</p>
                        @if($rec->sanction)<div><strong>Sanction:</strong> {{ $rec->sanction }}</div>@endif
                    </div>
                @empty
                    <div class="text-muted small">No disciplinary incidents recorded.</div>
                @endforelse
            </div>
        </div>
    </div>
    @can('discipline.manage')
    <div class="col-lg-4">
        <div class="sms-card">
            <div class="sms-card-header">Record Conduct / Incident</div>
            <div class="p-3">
                <form action="{{ route('welfare.discipline.store') }}" method="POST" class="row g-2">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                    <input type="hidden" name="term_id" value="{{ $activeTerm?->id }}">
                    <div class="col-12"><select name="student_id" class="form-select form-select-sm">@foreach($students as $st)<option value="{{ $st->id }}">{{ $st->full_name }}</option>@endforeach</select></div>
                    <div class="col-6"><input type="date" name="incident_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="col-6"><select name="severity" class="form-select form-select-sm"><option value="minor">Minor</option><option value="moderate">Moderate</option><option value="major">Major</option><option value="critical">Critical</option></select></div>
                    <div class="col-12"><input type="text" name="category" class="form-control form-control-sm" placeholder="Category (e.g. Truancy)" required></div>
                    <div class="col-12"><textarea name="description" rows="2" class="form-control form-control-sm" placeholder="Incident details..." required></textarea></div>
                    <div class="col-12"><input type="text" name="sanction" class="form-control form-control-sm" placeholder="Sanction / Action"></div>
                    <div class="col-6 form-check ms-2"><input type="checkbox" name="parent_notified" value="1" class="form-check-input" id="pn"><label for="pn" class="form-check-label small">Parent Notified</label></div>
                    <div class="col-5 form-check"><input type="checkbox" name="counseling_referred" value="1" class="form-check-input" id="cr"><label for="cr" class="form-check-label small">Counseling</label></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Save Record</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>
@endsection
