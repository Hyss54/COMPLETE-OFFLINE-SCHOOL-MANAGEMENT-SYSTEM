@extends('layouts.app')

@section('title', 'QR Student Verification')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="sms-card">
            <div class="sms-card-header bg-success-subtle text-success-emphasis">
                <i class="bi bi-qr-code-scan me-2"></i>Local Student Identity Verified
            </div>
            <div class="p-4 text-center">
                <h4 class="fw-bold mb-1">{{ $student->full_name }}</h4>
                <p class="mb-2">Permanent ID: <code>{{ $student->student_id_number }}</code> &middot; Adm No: <code>{{ $student->admission_number }}</code></p>
                <p class="text-muted mb-3">{{ $student->currentLevel->name }} — <strong>{{ $student->currentClass->name }}</strong></p>
                <span class="badge {{ $student->status === 'active' ? 'bg-success' : 'bg-danger' }} fs-6 mb-3">{{ strtoupper($student->status) }}</span>
                <div>
                    <a href="{{ route('students.show', $student) }}" class="btn btn-navy btn-sm">Open Full Student Profile</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
