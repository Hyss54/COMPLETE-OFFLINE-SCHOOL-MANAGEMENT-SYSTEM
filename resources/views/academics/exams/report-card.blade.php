@extends('layouts.app')

@section('title', 'Report Card — ' . $card->student->full_name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <h4 class="fw-bold mb-0">Official Student Report Card</h4>
    <div class="d-flex gap-2">
        <a href="{{ route('academics.exams.report-card.pdf', $card) }}" target="_blank" class="btn btn-sm btn-navy"><i class="bi bi-file-earmark-pdf me-1"></i> Download PDF</a>
        <button onclick="window.print()" class="btn btn-sm btn-outline-secondary">Print</button>
    </div>
</div>

<div class="sms-card p-4">
    <div class="text-center border-bottom pb-3 mb-3">
        <h4 class="fw-bold mb-0">{{ $school->name ?? 'School Management System' }}</h4>
        <div class="small text-muted">{{ $school->address ?? '' }} &middot; {{ $school->phone ?? '' }}</div>
        <h6 class="mt-2 mb-0 fw-bold text-uppercase">{{ $card->examination->name }} ({{ $card->examination->term->name }})</h6>
    </div>

    <div class="row small mb-3">
        <div class="col-md-6">
            <div><strong>Student:</strong> {{ $card->student->full_name }}</div>
            <div><strong>Permanent ID:</strong> <code>{{ $card->student->student_id_number }}</code></div>
            <div><strong>Class:</strong> {{ $card->schoolClass->name }}</div>
        </div>
        <div class="col-md-6 text-md-end">
            <div><strong>Total Score:</strong> {{ $card->total_marks }} &middot; <strong>Average:</strong> {{ $card->average_score }}%</div>
            @if($card->class_position)
                <div><strong>Class Position:</strong> {{ $card->class_position }} of {{ $card->class_size }}</div>
            @endif
            <div><strong>Attendance:</strong> {{ $card->attendance_present }} / {{ $card->attendance_days }} days</div>
        </div>
    </div>

    <table class="table table-bordered table-sm align-middle">
        <thead><tr><th>Subject</th><th class="text-center">CA</th><th class="text-center">Exam</th><th class="text-center">Total</th><th class="text-center">Grade / Competency</th><th>Remark</th><th class="text-center">Pos</th></tr></thead>
        <tbody>
        @foreach($marks as $m)
            <tr>
                <td class="fw-semibold">{{ $m->subject->name }}</td>
                <td class="text-center">{{ $m->ca_score }}</td>
                <td class="text-center">{{ $m->exam_score }}</td>
                <td class="text-center fw-bold">{{ $m->total_score }}</td>
                <td class="text-center">{{ $m->competency_level ?? $m->grade_label }}</td>
                <td>{{ $m->remark }}</td>
                <td class="text-center">{{ $m->subject_position ?? '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="mt-3 small">
        @foreach($card->comments as $c)
            <div class="mb-1"><strong>{{ ucwords(str_replace('_',' ',$c->author_role)) }} Remark:</strong> {{ $c->comment }}</div>
        @endforeach
    </div>

    @if(auth()->user()->can('exams.manage') || auth()->user()->can('academics.teach'))
    <form action="{{ route('academics.exams.report-card.comment', $card) }}" method="POST" class="row g-2 mt-3 border-top pt-3 no-print">
        @csrf
        <div class="col-md-3">
            <select name="author_role" class="form-select form-select-sm">
                <option value="class_teacher">Class Teacher</option>
                <option value="house_master">House Master</option>
                <option value="headmaster">Headmaster</option>
            </select>
        </div>
        <div class="col-md-7"><input type="text" name="comment" class="form-control form-control-sm" placeholder="Enter official remark..." required></div>
        <div class="col-md-2"><button class="btn btn-sm btn-navy w-100">Save Remark</button></div>
    </form>
    @endif
</div>
@endsection
