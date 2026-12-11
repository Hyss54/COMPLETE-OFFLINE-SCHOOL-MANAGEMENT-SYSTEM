@extends('layouts.app')

@section('title', 'Academic Transcript — ' . $student->full_name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <h4 class="fw-bold mb-0">Official Academic Transcript</h4>
    <button onclick="window.print()" class="btn btn-sm btn-navy"><i class="bi bi-printer me-1"></i> Print Transcript</button>
</div>
<div class="sms-card p-4">
    <div class="text-center border-bottom pb-3 mb-3">
        <h4 class="fw-bold mb-0">{{ $school->name ?? 'School Management System' }}</h4>
        <div class="small text-muted">{{ $school->address ?? '' }}</div>
        <h6 class="mt-2 fw-bold">CUMULATIVE ACADEMIC TRANSCRIPT</h6>
    </div>
    <div class="mb-3 small">
        <strong>Student:</strong> {{ $student->full_name }} &middot; <strong>Permanent ID:</strong> <code>{{ $student->student_id_number }}</code> &middot; <strong>Current Level:</strong> {{ $student->currentLevel->name }}
    </div>
    @forelse($marksByTerm as $termTitle => $items)
        <h6 class="fw-bold mt-3">{{ $termTitle }} ({{ $items->first()->schoolClass->name }})</h6>
        <table class="table table-bordered table-sm">
            <thead><tr><th>Subject</th><th>CA</th><th>Exam</th><th>Total</th><th>Grade</th><th>Remark</th></tr></thead>
            <tbody>
            @foreach($items as $m)
                <tr><td>{{ $m->subject->name }}</td><td>{{ $m->ca_score }}</td><td>{{ $m->exam_score }}</td><td class="fw-bold">{{ $m->total_score }}</td><td>{{ $m->competency_level ?? $m->grade_label }}</td><td>{{ $m->remark }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @empty
        <div class="text-muted small">No published examination records found for this student yet.</div>
    @endforelse
</div>
@endsection
