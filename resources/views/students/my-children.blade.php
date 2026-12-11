@extends('layouts.app')

@section('title', 'My Children')

@section('content')
<h4 class="fw-bold mb-3" style="color:var(--sms-navy-900);">My Linked Children</h4>
<div class="row g-3">
    @forelse($children as $child)
        <div class="col-md-6 col-lg-4">
            <div class="sms-card p-3 h-100">
                <h5 class="fw-bold mb-1">{{ $child->full_name }}</h5>
                <div class="small text-muted mb-2">ID: <code>{{ $child->student_id_number }}</code></div>
                <div class="small mb-3">{{ $child->currentLevel->name }} &mdash; <strong>{{ $child->currentClass->name }}</strong></div>
                <a href="{{ route('students.show', $child) }}" class="btn btn-sm btn-navy">View Profile &amp; ID Card</a>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="sms-card p-4 text-muted">No children are currently linked to your guardian account.</div></div>
    @endforelse
</div>
@endsection
