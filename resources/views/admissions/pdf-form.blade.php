<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1c2735; }
        .header { text-align: center; border-bottom: 2px solid #102a4c; padding-bottom: 10px; margin-bottom: 16px; }
        .header h2 { margin: 0; color: #102a4c; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; width: 32%; }
        .section { background: #102a4c; color: #fff; padding: 5px 8px; font-weight: bold; margin-bottom: 6px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $school->name ?? 'School Management System' }}</h2>
        <div>{{ $school->address ?? '' }} &middot; {{ $school->phone ?? '' }}</div>
        <h4 style="margin:8px 0 0;">OFFICIAL STUDENT ADMISSION APPLICATION FORM</h4>
    </div>
    <div class="section">Application Summary</div>
    <table>
        <tr><th>Application No</th><td>{{ $admission->application_no }}</td></tr>
        <tr><th>Status</th><td>{{ strtoupper($admission->status) }}</td></tr>
        <tr><th>Full Name</th><td>{{ $admission->full_name }}</td></tr>
        <tr><th>Gender / DOB</th><td>{{ ucfirst($admission->gender) }} / {{ $admission->date_of_birth->format('d M Y') }}</td></tr>
        <tr><th>Nationality</th><td>{{ $admission->nationality }}</td></tr>
        <tr><th>Residential Address</th><td>{{ $admission->residential_address }} {{ $admission->gps_address ? "({$admission->gps_address})" : '' }}</td></tr>
        <tr><th>Preferred Placement</th><td>{{ $admission->preferredLevel->name }} — {{ $admission->preferredClass->name }} ({{ ucfirst($admission->boarding_preference) }})</td></tr>
    </table>
    <div class="section">Parent / Guardian Details</div>
    <table>
        <tr><th>Name</th><th>Relationship</th><th>Phone</th><th>Occupation</th></tr>
        @foreach($admission->guardian_payload ?? [] as $g)
            <tr>
                <td>{{ $g['full_name'] ?? '' }}</td>
                <td>{{ $g['relationship'] ?? '' }}</td>
                <td>{{ $g['phone_primary'] ?? '' }}</td>
                <td>{{ $g['occupation'] ?? '—' }}</td>
            </tr>
        @endforeach
    </table>
</body>
</html>
