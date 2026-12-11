<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1c2735; }
        .header { text-align: center; border-bottom: 2px solid #102a4c; padding-bottom: 8px; margin-bottom: 12px; }
        .header h2 { margin: 0; color: #102a4c; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; }
        th { background: #f1f5f9; text-align: left; }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $school->name ?? 'School Management System' }}</h2>
        <div>{{ $school->address ?? '' }} &middot; {{ $school->phone ?? '' }}</div>
        <h4 style="margin:6px 0 0;">TERMINAL REPORT CARD — {{ strtoupper($card->examination->name) }}</h4>
    </div>
    <table>
        <tr>
            <td><strong>Student:</strong> {{ $card->student->full_name }}</td>
            <td><strong>ID:</strong> {{ $card->student->student_id_number }}</td>
            <td><strong>Class:</strong> {{ $card->schoolClass->name }}</td>
        </tr>
        <tr>
            <td><strong>Total Marks:</strong> {{ $card->total_marks }}</td>
            <td><strong>Average:</strong> {{ $card->average_score }}%</td>
            <td><strong>Position:</strong> {{ $card->class_position ? "{$card->class_position} / {$card->class_size}" : 'N/A' }}</td>
        </tr>
    </table>
    <table>
        <thead><tr><th>Subject</th><th>CA</th><th>Exam</th><th>Total</th><th>Grade</th><th>Remark</th><th>Pos</th></tr></thead>
        <tbody>
        @foreach($marks as $m)
            <tr>
                <td>{{ $m->subject->name }}</td>
                <td>{{ $m->ca_score }}</td>
                <td>{{ $m->exam_score }}</td>
                <td><strong>{{ $m->total_score }}</strong></td>
                <td>{{ $m->competency_level ?? $m->grade_label }}</td>
                <td>{{ $m->remark }}</td>
                <td>{{ $m->subject_position ?? '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @foreach($card->comments as $c)
        <p style="margin:4px 0;"><strong>{{ ucwords(str_replace('_',' ',$c->author_role)) }}:</strong> {{ $c->comment }}</p>
    @endforeach
</body>
</html>
