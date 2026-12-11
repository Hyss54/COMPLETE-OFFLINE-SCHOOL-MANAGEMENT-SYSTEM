@extends('layouts.app')

@section('title', 'Marks Entry')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">{{ $examSubject->schoolClass->name }} — {{ $examSubject->subject->name }}</h4>
        <div class="small text-muted">{{ $examSubject->examination->name }} &middot; Max CA: {{ $examSubject->max_ca_score }} | Max Exam: {{ $examSubject->max_exam_score }}</div>
    </div>
    <a href="{{ route('academics.exams.show', $examSubject->examination) }}" class="btn btn-sm btn-outline-secondary">Back to Exam</a>
</div>

@php $isCompetency = $examSubject->examination->gradingScale->scale_type === 'competency'; @endphp

<div class="sms-card">
    <form action="{{ route('academics.exams.marks.save', $examSubject) }}" method="POST">
        @csrf
        <div class="table-responsive">
            <table class="table table-sm mb-0 align-middle">
                <thead>
                <tr>
                    <th>Student ID</th>
                    <th>Student Name</th>
                    <th>CA Score (Max {{ $examSubject->max_ca_score }})</th>
                    <th>Exam Score (Max {{ $examSubject->max_exam_score }})</th>
                    @if($isCompetency)<th>Competency</th>@endif
                    <th>Total</th>
                    <th>Grade</th>
                    <th>Pos</th>
                    <th>Absent</th>
                </tr>
                </thead>
                <tbody>
                @foreach($students as $st)
                    @php $mk = $existingMarks[$st->id] ?? null; @endphp
                    <tr>
                        <td><code>{{ $st->student_id_number }}</code></td>
                        <td class="fw-semibold">{{ $st->full_name }}</td>
                        <td><input type="number" step="0.01" min="0" max="{{ $examSubject->max_ca_score }}" name="marks[{{ $st->id }}][ca_score]" value="{{ $mk?->ca_score ?? 0 }}" class="form-control form-control-sm" style="width:95px;"></td>
                        <td><input type="number" step="0.01" min="0" max="{{ $examSubject->max_exam_score }}" name="marks[{{ $st->id }}][exam_score]" value="{{ $mk?->exam_score ?? 0 }}" class="form-control form-control-sm" style="width:95px;"></td>
                        @if($isCompetency)
                            <td>
                                <select name="marks[{{ $st->id }}][competency_level]" class="form-select form-select-sm">
                                    @foreach(['Emerging','Developing','Proficient','Advanced'] as $lvl)
                                        <option value="{{ $lvl }}" {{ ($mk?->competency_level ?? 'Proficient') === $lvl ? 'selected' : '' }}>{{ $lvl }}</option>
                                    @endforeach
                                </select>
                            </td>
                        @endif
                        <td class="fw-bold">{{ $mk?->total_score ?? '—' }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $mk?->grade_label ?? '—' }}</span></td>
                        <td>{{ $mk?->subject_position ?? '—' }}</td>
                        <td><input type="checkbox" name="marks[{{ $st->id }}][is_absent]" value="1" class="form-check-input" {{ $mk?->is_absent ? 'checked' : '' }}></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">
            <button type="submit" class="btn btn-navy btn-sm" data-lock-submit>Save &amp; Calculate Grades</button>
        </div>
    </form>
</div>
@endsection
