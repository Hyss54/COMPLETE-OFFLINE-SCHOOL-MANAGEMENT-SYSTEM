<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        h2, h4 { margin: 0; color: #102a4c; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; }
        th { background: #f1f5f9; }
    </style>
</head>
<body>
    <h2>{{ $school->name ?? 'School Management System' }}</h2>
    <h4>{{ $title }} &middot; Generated {{ now()->format('d M Y H:i') }}</h4>
    <table>
        <thead><tr><th>Student ID</th><th>Admission No</th><th>Full Name</th><th>Gender</th><th>Level</th><th>Class</th><th>Boarding</th><th>Status</th></tr></thead>
        <tbody>
        @foreach($students as $s)
            <tr>
                <td>{{ $s->student_id_number }}</td><td>{{ $s->admission_number }}</td><td>{{ $s->full_name }}</td>
                <td>{{ ucfirst($s->gender) }}</td><td>{{ $s->currentLevel->name }}</td><td>{{ $s->currentClass->name }}</td>
                <td>{{ ucfirst($s->boarding_status) }}</td><td>{{ strtoupper($s->status) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</body>
</html>
