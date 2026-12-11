@extends('layouts.app')

@section('title', 'Cashbook & Financial Reports')

@section('content')
@php $cur = $smsSchool->currency_symbol ?? 'GH₵'; @endphp
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">Cashbook Ledger &amp; Financial Reports</h4>
    <div class="d-flex gap-2">
        <a href="{{ route('finance.reports', ['from' => $from, 'to' => $to, 'export' => 'cashbook_csv']) }}" class="btn btn-sm btn-outline-success">Export Cashbook CSV</a>
        <a href="{{ route('finance.reports', ['export' => 'debtors_csv']) }}" class="btn btn-sm btn-outline-danger">Export Debtors CSV</a>
    </div>
</div>

<div class="sms-card p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3"><label class="small">From Date</label><input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm"></div>
        <div class="col-md-3"><label class="small">To Date</label><input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><button class="btn btn-sm btn-navy w-100">Apply Period</button></div>
    </form>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="sms-card p-3 border-start border-4 border-success"><div class="small text-muted">Period Income</div><h4 class="fw-bold mb-0">{{ $cur }} {{ number_format($totalIncome, 2) }}</h4></div></div>
    <div class="col-md-4"><div class="sms-card p-3 border-start border-4 border-danger"><div class="small text-muted">Period Expenditure</div><h4 class="fw-bold mb-0">{{ $cur }} {{ number_format($totalExpense, 2) }}</h4></div></div>
    <div class="col-md-4"><div class="sms-card p-3 border-start border-4 border-primary"><div class="small text-muted">Net Cash Surplus</div><h4 class="fw-bold mb-0">{{ $cur }} {{ number_format($totalIncome - $totalExpense, 2) }}</h4></div></div>
</div>

<div class="sms-card mb-3">
    <div class="sms-card-header">Daily Cashbook Ledger</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Date</th><th>Ref</th><th>Type</th><th>Description</th><th>Method</th><th class="text-end">Debit (In)</th><th class="text-end">Credit (Out)</th></tr></thead>
            <tbody>
            @forelse($cashbook as $cb)
                <tr>
                    <td class="small">{{ $cb->entry_date->format('d M Y') }}</td>
                    <td><code>{{ $cb->reference_no }}</code></td>
                    <td class="small">{{ strtoupper($cb->entry_type) }}</td>
                    <td class="small">{{ $cb->description }}</td>
                    <td class="small">{{ $cb->paymentMethod->name }}</td>
                    <td class="text-end text-success">{{ $cb->debit_amount > 0 ? number_format((float)$cb->debit_amount, 2) : '—' }}</td>
                    <td class="text-end text-danger">{{ $cb->credit_amount > 0 ? number_format((float)$cb->credit_amount, 2) : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-3">No cashbook entries for this period.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="sms-card">
    <div class="sms-card-header">Outstanding Student Debt Report</div>
    <table class="table table-sm mb-0">
        <thead><tr><th>Invoice</th><th>Student</th><th>Class</th><th class="text-end">Balance Due</th></tr></thead>
        <tbody>
        @forelse($debtors as $db)
            <tr><td><code>{{ $db->invoice_no }}</code></td><td>{{ $db->student->full_name }}</td><td>{{ $db->student->currentClass->name }}</td><td class="text-end fw-bold text-danger">{{ $cur }} {{ number_format((float)$db->balance, 2) }}</td></tr>
        @empty
            <tr><td colspan="4" class="text-center text-muted py-3">No outstanding debts.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
