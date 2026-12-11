@extends('layouts.app')

@section('title', 'My Library Borrowings')

@section('content')
<h4 class="fw-bold mb-3" style="color:var(--sms-navy-900);">My Library Borrowing History</h4>
<div class="sms-card">
    <table class="table table-sm mb-0">
        <thead><tr><th>Accession</th><th>Book Title</th><th>Borrowed</th><th>Due Date</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($borrowings as $b)
            <tr><td><code>{{ $b->copy->accession_no }}</code></td><td class="fw-semibold">{{ $b->copy->book->title }}</td><td class="small">{{ $b->borrowed_at->format('d M Y') }}</td><td class="small">{{ $b->due_date->format('d M Y') }}</td><td><span class="badge bg-light text-dark border">{{ strtoupper($b->status) }}</span></td></tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-4">No books borrowed yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
