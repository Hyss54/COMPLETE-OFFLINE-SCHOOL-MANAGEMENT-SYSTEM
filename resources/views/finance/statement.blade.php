@extends('layouts.app')

@section('title', 'Fee Statement — ' . $student->full_name)

@section('content')
@php $cur = $smsSchool->currency_symbol ?? 'GH₵'; @endphp
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <div>
        <h4 class="fw-bold mb-0">Student Account Statement — {{ $student->full_name }}</h4>
        <div class="small text-muted">{{ $student->student_id_number }} &middot; {{ $student->currentClass->name }}</div>
    </div>
    <a href="{{ route('finance.statement.pdf', $student) }}" target="_blank" class="btn btn-sm btn-navy"><i class="bi bi-file-earmark-pdf me-1"></i> Statement PDF</a>
</div>
<div class="sms-card">
    <table class="table table-sm mb-0">
        <thead><tr><th>Invoice</th><th>Academic Period</th><th>Gross</th><th>Discount</th><th>Net</th><th>Paid</th><th>Balance</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse($invoices as $inv)
            <tr>
                <td><code>{{ $inv->invoice_no }}</code></td>
                <td>{{ $inv->academicYear->name }} ({{ $inv->term->name }})</td>
                <td>{{ $cur }} {{ number_format((float)$inv->gross_amount, 2) }}</td>
                <td>{{ $cur }} {{ number_format((float)$inv->discount_amount, 2) }}</td>
                <td>{{ $cur }} {{ number_format((float)$inv->net_amount, 2) }}</td>
                <td class="text-success">{{ $cur }} {{ number_format((float)$inv->paid_amount, 2) }}</td>
                <td class="fw-bold text-danger">{{ $cur }} {{ number_format((float)$inv->balance, 2) }}</td>
                <td><span class="badge bg-light text-dark border">{{ strtoupper($inv->status) }}</span></td>
                <td><a href="{{ route('finance.invoices.show', $inv) }}" class="btn btn-xs btn-outline-primary py-0 px-2 small">Details</a></td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-center text-muted py-4">No invoices on account.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
