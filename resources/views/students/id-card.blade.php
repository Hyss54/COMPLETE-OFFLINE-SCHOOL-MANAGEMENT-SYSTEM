@extends('layouts.app')

@section('title', 'Student ID Card — ' . $student->student_id_number)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <h4 class="fw-bold mb-0">Printable Student Identity Card</h4>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-sm btn-navy"><i class="bi bi-printer me-1"></i> Print Card</button>
        <a href="{{ route('students.id-card-pdf', $student) }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-earmark-pdf me-1"></i> Download PDF</a>
        <a href="{{ route('students.show', $student) }}" class="btn btn-sm btn-outline-secondary">Back to Profile</a>
    </div>
</div>

<div class="d-flex justify-content-center py-4">
    <div class="border rounded-3 shadow-sm overflow-hidden bg-white" style="width:390px;">
        <div class="text-white px-3 py-2 d-flex align-items-center justify-content-between" style="background:var(--sms-navy-900);">
            <div>
                <div class="fw-bold" style="font-size:0.9rem;">{{ $school->name ?? 'School Management System' }}</div>
                <div class="text-white-50" style="font-size:0.7rem;">STUDENT IDENTITY CARD</div>
            </div>
            <span class="badge bg-light text-dark">{{ $student->currentLevel->code }}</span>
        </div>
        <div class="p-3 d-flex align-items-center gap-3">
            @if($student->photo_path)
                <img src="{{ route('students.photo', $student) }}" alt="Photo" class="rounded border" style="width:82px;height:94px;object-fit:cover;">
            @else
                <div class="rounded border bg-light d-flex align-items-center justify-content-center" style="width:82px;height:94px;">
                    <i class="bi bi-person fs-1 text-secondary"></i>
                </div>
            @endif
            <div class="flex-grow-1 small">
                <div class="fw-bold fs-6 text-dark">{{ $student->full_name }}</div>
                <div class="text-muted">ID: <strong class="text-dark">{{ $student->student_id_number }}</strong></div>
                <div class="text-muted">Adm No: {{ $student->admission_number }}</div>
                <div class="text-muted">Class: <strong>{{ $student->currentClass->name }}</strong></div>
                <div class="text-muted">Level: {{ $student->currentLevel->name }}</div>
            </div>
            <div class="text-center">{!! $qrSvg !!}</div>
        </div>
        <div class="bg-light px-3 py-1 border-top d-flex justify-content-between" style="font-size:0.7rem;">
            <span>{{ $school->phone ?? '' }}</span>
            <span>Valid Academic Identity</span>
        </div>
    </div>
</div>
@endsection
