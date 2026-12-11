@extends('layouts.app')

@section('title', 'Published Results')

@section('content')
<h4 class="fw-bold mb-3" style="color:var(--sms-navy-900);">Published Examination Report Cards</h4>
<div class="sms-card">
    <table class="table table-hover mb-0">
        <thead><tr><th>Student</th><th>Examination</th><th>Term</th><th>Class</th><th>Average</th><th>Position</th><th></th></tr></thead>
        <tbody>
        @forelse($cards as $c)
            <tr>
                <td class="fw-semibold">{{ $c->student->full_name }}</td>
                <td>{{ $c->examination->name }}</td>
                <td class="small">{{ $c->examination->academicYear->name }} ({{ $c->examination->term->name }})</td>
                <td>{{ $c->schoolClass->name }}</td>
                <td class="fw-bold">{{ $c->average_score }}%</td>
                <td>{{ $c->class_position ? "{$c->class_position} / {$c->class_size}" : 'N/A' }}</td>
                <td class="text-end">
                    <a href="{{ route('academics.exams.report-card', $c) }}" class="btn btn-sm btn-outline-primary">View</a>
                    <a href="{{ route('academics.exams.report-card.pdf', $c) }}" target="_blank" class="btn btn-sm btn-navy">PDF</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4">No published report cards available yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
