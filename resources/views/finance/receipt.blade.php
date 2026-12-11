@extends('layouts.app')

@section('title', 'Official Receipt ' . $receipt->receipt_no)

@section('content')
@php $cur = $school->currency_symbol ?? 'GH₵'; $pay = $receipt->payment; @endphp
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <h4 class="fw-bold mb-0">Official Fee Payment Receipt</h4>
    <div class="d-flex gap-2">
        <a href="{{ route('finance.receipt.pdf', $receipt) }}" target="_blank" class="btn btn-sm btn-navy"><i class="bi bi-file-earmark-pdf me-1"></i> Download Receipt PDF</a>
        <button onclick="window.print()" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer me-1"></i> Print</button>
        <a href="{{ route('finance.invoices.show', $pay->invoice) }}" class="btn btn-sm btn-outline-primary">Back to Invoice</a>
    </div>
</div>

<div class="sms-card p-4 mx-auto" style="max-width:680px;">
    @if($receipt->is_void)
        <div class="alert alert-danger text-center fw-bold">VOIDED RECEIPT — REVERSED ({{ $receipt->void_reason }})</div>
    @endif
    <div class="text-center border-bottom pb-3 mb-3">
        <h4 class="fw-bold mb-0">{{ $school->name ?? 'School Management System' }}</h4>
        <div class="small text-muted">{{ $school->address ?? '' }} &middot; {{ $school->phone ?? '' }}</div>
        <h6 class="mt-2 mb-0 fw-bold">OFFICIAL PAYMENT RECEIPT</h6>
    </div>
    <div class="row small mb-3">
        <div class="col-6">
            <div><strong>Receipt No:</strong> <code>{{ $receipt->receipt_no }}</code></div>
            <div><strong>Transaction Ref:</strong> <code>{{ $pay->transaction_ref }}</code></div>
            <div><strong>Payment Date:</strong> {{ $pay->payment_date->format('d M Y') }}</div>
        </div>
        <div class="col-6 text-end">
            <div><strong>Student:</strong> {{ $pay->student->full_name }}</div>
            <div><strong>Student ID:</strong> <code>{{ $pay->student->student_id_number }}</code></div>
            <div><strong>Class:</strong> {{ $pay->student->currentClass->name }}</div>
        </div>
    </div>
    <table class="table table-bordered table-sm mb-3">
        <tr><th>Invoice No</th><td>{{ $pay->invoice->invoice_no }}</td></tr>
        <tr><th>Payment Method</th><td>{{ $pay->paymentMethod->name }} {{ $pay->external_reference ? "({$pay->external_reference})" : '' }}</td></tr>
        <tr><th>Amount Paid</th><td class="fw-bold fs-5 text-success">{{ $cur }} {{ number_format((float)$pay->amount, 2) }}</td></tr>
        <tr><th>Remaining Invoice Balance</th><td class="fw-bold">{{ $cur }} {{ number_format((float)$pay->invoice->balance, 2) }}</td></tr>
    </table>
    <div class="d-flex justify-content-between small text-muted pt-2 border-top">
        <span>Received By: {{ $receipt->issuer->full_name }}</span>
        <span>Issued At: {{ $receipt->issued_at->format('d M Y H:i') }}</span>
    </div>
</div>
@endsection
