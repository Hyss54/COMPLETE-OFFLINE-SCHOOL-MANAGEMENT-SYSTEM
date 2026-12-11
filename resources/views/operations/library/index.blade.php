@extends('layouts.app')

@section('title', 'Library Management')

@section('content')
<h4 class="fw-bold mb-3" style="color:var(--sms-navy-900);">Library Catalog &amp; Circulation</h4>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="sms-card mb-3">
            <div class="p-3 border-bottom">
                <form method="GET" class="d-flex gap-2">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search ISBN, Title, or Author...">
                    <button class="btn btn-sm btn-navy">Search</button>
                </form>
            </div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Title</th><th>Author</th><th>Category</th><th>Available / Total</th><th>Shelf</th></tr></thead>
                <tbody>
                @forelse($books as $bk)
                    <tr><td class="fw-semibold">{{ $bk->title }}<div class="small text-muted">{{ $bk->isbn }}</div></td><td class="small">{{ $bk->author }}</td><td class="small">{{ $bk->category->name }}</td><td><span class="badge {{ $bk->available_copies > 0 ? 'bg-success' : 'bg-danger' }}">{{ $bk->available_copies }} / {{ $bk->total_copies }}</span></td><td class="small">{{ $bk->shelf_location }}</td></tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">No books cataloged yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="sms-card">
            <div class="sms-card-header">Active Borrowings &amp; Returns</div>
            <table class="table table-sm mb-0 align-middle">
                <thead><tr><th>Accession</th><th>Book</th><th>Borrower</th><th>Due Date</th><th></th></tr></thead>
                <tbody>
                @forelse($activeBorrowings as $br)
                    <tr>
                        <td><code>{{ $br->copy->accession_no }}</code></td>
                        <td class="small fw-semibold">{{ $br->copy->book->title }}</td>
                        <td class="small">{{ ucfirst($br->borrower_type) }} #{{ $br->borrower_id }}</td>
                        <td class="small {{ $br->due_date->isPast() ? 'text-danger fw-bold' : '' }}">{{ $br->due_date->format('d M Y') }}</td>
                        <td class="text-end">
                            @can('library.manage')
                            <form action="{{ route('library.return', $br) }}" method="POST" class="d-inline">
                                @csrf
                                <input type="hidden" name="condition_on_return" value="good">
                                <button class="btn btn-xs btn-outline-success py-0 px-2 small">Return</button>
                            </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">No active book loans.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @can('library.manage')
    <div class="col-lg-4 d-flex flex-column gap-3">
        <div class="sms-card">
            <div class="sms-card-header">Issue Book Copy</div>
            <div class="p-3">
                <form action="{{ route('library.checkout') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12"><select name="book_copy_id" class="form-select form-select-sm">@foreach($availableCopies as $cp)<option value="{{ $cp->id }}">{{ $cp->accession_no }} — {{ $cp->book->title }}</option>@endforeach</select></div>
                    <div class="col-5"><select name="borrower_type" class="form-select form-select-sm"><option value="student">Student</option><option value="staff">Staff</option></select></div>
                    <div class="col-7"><select name="borrower_id" class="form-select form-select-sm">@foreach($students as $st)<option value="{{ $st->id }}">{{ $st->student_id_number }} - {{ $st->full_name }}</option>@endforeach</select></div>
                    <div class="col-12"><label class="small">Due Date</label><input type="date" name="due_date" value="{{ now()->addDays(14)->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Issue Copy</button></div>
                </form>
            </div>
        </div>

        <div class="sms-card">
            <div class="sms-card-header">Register New Book</div>
            <div class="p-3">
                <form action="{{ route('library.books.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12"><select name="library_category_id" class="form-select form-select-sm">@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div class="col-12"><input type="text" name="title" class="form-control form-control-sm" placeholder="Book Title *" required></div>
                    <div class="col-8"><input type="text" name="author" class="form-control form-control-sm" placeholder="Author *" required></div>
                    <div class="col-4"><input type="number" name="total_copies" class="form-control form-control-sm" value="1" min="1" required></div>
                    <div class="col-6"><input type="text" name="isbn" class="form-control form-control-sm" placeholder="ISBN"></div>
                    <div class="col-6"><input type="text" name="shelf_location" class="form-control form-control-sm" placeholder="Shelf"></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Add to Catalog</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>
@endsection
