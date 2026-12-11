@extends('layouts.app')

@section('title', 'Class Broadsheet')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 no-print">
    <div>
        <h4 class="fw-bold mb-0">Class Broadsheet — {{ $examination->name }}</h4>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('academics.exams.broadsheet', ['examination' => $examination, 'class_id' => $classId, 'export' => 'csv']) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV/Excel</a>
        <button onclick="window.print()" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer me-1"></i> Print</button>
        <a href="{{ route('academics.exams.show', $examination) }}" class="btn btn-sm btn-outline-primary">Back</a>
    </div>
</div>

<form method="GET" class="mb-3 no-print">
    <select name="class_id" class="form-select form-select-sm" style="width:260px;" onchange="this.form.submit()">
        @foreach($classes as $c)<option value="{{ $c->id }}" {{ $classId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
    </select>
</form>

<div class="sms-card">
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-0 align-middle">
            <thead>
            <tr>
                <th>Student ID</th>
                <th>Student Name</th>
                @foreach($examSubjects as $es)
                    <th class="text-center">{{ $es->subject->short_name ?? $es->subject->code }}</th>
                @endforeach
                <th class="text-center">Total</th>
                <th class="text-center">Avg</th>
                <th class="text-center">Pos</th>
                <th class="no-print">Report Card</th>
            </tr>
            </thead>
            <tbody>
            @foreach($students as $st)
                @php
                    $stMarks = ($marks[$st->id] ?? collect())->keyBy('subject_id');
                    $card = $reportCards[$st->id] ?? null;
                @endphp
                <tr>
                    <td><code>{{ $st->student_id_number }}</code></td>
                    <td class="fw-semibold">{{ $st->full_name }}</td>
                    @foreach($examSubjects as $es)
                        @php $mk = $stMarks[$es->subject_id] ?? null; @endphp
                        <td class="text-center small">{{ $mk ? "{$mk->total_score} ({$mk->grade_label})" : '—' }}</td>
                    @endforeach
                    <td class="text-center fw-bold">{{ $card?->total_marks ?? '—' }}</td>
                    <td class="text-center">{{ $card?->average_score ?? '—' }}</td>
                    <td class="text-center fw-bold">{{ $card?->class_position ?? '—' }}</td>
                    <td class="no-print text-center">
                        @if($card)
                            <a href="{{ route('academics.exams.report-card', $card) }}" class="btn btn-xs btn-outline-primary py-0 px-2 small">View</a>
                        @else
                            <span class="small text-muted">Pending</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
