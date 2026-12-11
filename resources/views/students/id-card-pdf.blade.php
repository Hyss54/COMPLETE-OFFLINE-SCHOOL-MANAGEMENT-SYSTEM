<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 4px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; margin: 0; color: #1c2735; }
        .card { border: 1px solid #102a4c; border-radius: 6px; overflow: hidden; }
        .top { background: #102a4c; color: #fff; padding: 6px 8px; }
        .top h4 { margin: 0; font-size: 10px; }
        .top small { font-size: 7px; color: #cbd5e1; }
        .body-table { width: 100%; border-collapse: collapse; }
        .body-table td { padding: 6px; vertical-align: middle; }
        .footer { background: #f1f5f9; padding: 3px 8px; font-size: 7px; border-top: 1px solid #cbd5e1; }
    </style>
</head>
<body>
<div class="card">
    <div class="top">
        <h4>{{ $school->name ?? 'School Management System' }}</h4>
        <small>OFFICIAL STUDENT IDENTITY CARD &middot; {{ $student->currentLevel->code }}</small>
    </div>
    <table class="body-table">
        <tr>
            <td style="width:52px;">
                @if($photoDataUri)
                    <img src="{{ $photoDataUri }}" style="width:48px;height:58px;border:1px solid #cbd5e1;">
                @else
                    <div style="width:48px;height:58px;border:1px solid #cbd5e1;text-align:center;line-height:58px;background:#f8fafc;">PHOTO</div>
                @endif
            </td>
            <td>
                <div style="font-weight:bold;font-size:10px;">{{ $student->full_name }}</div>
                <div>ID: <strong>{{ $student->student_id_number }}</strong></div>
                <div>Adm: {{ $student->admission_number }}</div>
                <div>Class: <strong>{{ $student->currentClass->name }}</strong></div>
                <div>Level: {{ $student->currentLevel->name }}</div>
            </td>
            <td style="width:62px;text-align:right;">
                <img src="{{ $qrDataUri }}" style="width:58px;height:58px;">
            </td>
        </tr>
    </table>
    <div class="footer">{{ $school->phone ?? '' }} &middot; Offline Verified Identity</div>
</div>
</body>
</html>
