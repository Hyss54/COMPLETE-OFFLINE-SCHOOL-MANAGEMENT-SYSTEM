@extends('layouts.app')

@section('title', 'Finance & Fee Billing')

@section('content')
@php $cur = $smsSchool->currency_symbol ?? 'GH₵'; @endphp
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">Finance, Student Billing &amp; Fee Collection</h4>
        <div class="text-muted small">Transactional invoicing, idempotent payment receipts, balance tracking, and audit controls.</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('finance.structures') }}" class="btn btn-sm btn-outline-primary">Fee Structures</a>
        <a href="{{ route('finance.reports') }}" class="btn btn-sm btn-outline-secondary">Cashbook &amp; Reports</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="sms-card p-3 border-start border-4 border-success"><div class="small text-muted">Today's Collections</div><h4 class="fw-bold mb-0">{{ $cur }} {{ number_format((float)$summary['today_collections'], 2) }}</h4></div></div>
    <div class="col-md-3"><div class="sms-card p-3 border-start border-4 border-primary"><div class="small text-muted">Total Collections</div><h4 class="fw-bold mb-0">{{ $cur }} {{ number_format((float)$summary['total_collections'], 2) }}</h4></div></div>
    <div class="col-md-3"><div class="sms-card p-3 border-start border-4 border-danger"><div class="small text-muted">Outstanding Balances</div><h4 class="fw-bold mb-0">{{ $cur }} {{ number_format((float)$summary['outstanding_fees'], 2) }}</h4></div></div>
    <div class="col-md-3"><div class="sms-card p-3 border-start border-4 border-warning"><div class="small text-muted">Pending Adjustments</div><h4 class="fw-bold mb-0">{{ $summary['pending_adjustments'] }}</h4></div></div>
</div>

@can('finance.collect')
<div class="sms-card p-3 mb-3">
    <form action="{{ route('finance.invoices.generate') }}" method="POST" class="row g-2 align-items-end">
        @csrf
        <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
        <input type="hidden" name="term_id" value="{{ $activeTerm?->id }}">
        <div class="col-md-3"><div class="small fw-semibold">Bulk Term Billing ({{ $activeTerm?->name }})</div></div>
        <div class="col-md-3"><select name="educational_level_id" class="form-select form-select-sm"><option value="">All Educational Levels</option>@foreach($levels as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><select name="class_id" class="form-select form-select-sm"><option value="">All Classes</option>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><button class="btn btn-sm btn-navy w-100" data-lock-submit><i class="bi bi-receipt-cutoff me-1"></i> Generate Term Invoices</button></div>
    </form>
</div>
@endcan

<div class="sms-card p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4"><input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Invoice No, Student ID, or Name..."></div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Invoice Statuses</option>
                @foreach(['unpaid','partial','paid','void'] as $st)<option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="class_id" class="form-select form-select-sm">
                <option value="">All Classes</option>
                @foreach($classes as $c)<option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1"><button class="btn btn-sm btn-navy w-100">Filter</button><a href="{{ route('finance.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a></div>
    </form>
</div>

<div class="sms-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Invoice No</th><th>Student</th><th>Class</th><th>Term</th><th>Net</th><th>Paid</th><th>Balance</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($invoices as $inv)
                <tr>
                    <td><code>{{ $inv->invoice_no }}</code></td>
                    <td><div class="fw-semibold">{{ $inv->student->full_name }}</div><small class="text-muted">{{ $inv->student->student_id_number }}</small></td>
                    <td class="small">{{ $inv->student->currentClass->name }}</td>
                    <td class="small">{{ $inv->term->name }}</td>
                    <td>{{ $cur }} {{ number_format((float)$inv->net_amount, 2) }}</td>
                    <td class="text-success">{{ $cur }} {{ number_format((float)$inv->paid_amount, 2) }}</td>
                    <td class="fw-bold {{ $inv->balance > 0 ? 'text-danger' : 'text-success' }}">{{ $cur }} {{ number_format((float)$inv->balance, 2) }}</td>
                    <td><span class="badge {{ $inv->status === 'paid' ? 'bg-success' : ($inv->status === 'partial' ? 'bg-warning text-dark' : 'bg-danger') }}">{{ strtoupper($inv->status) }}</span></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('finance.invoices.show', $inv) }}" class="btn btn-sm btn-navy">Collect / View</a>
                        <a href="{{ route('finance.statement', $inv->student) }}" class="btn btn-sm btn-outline-secondary">Statement</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-muted py-4">No student invoices generated yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($invoices->hasPages())<div class="p-3 border-top">{{ $invoices->links() }}</div>@endif
</div>
@endsection
