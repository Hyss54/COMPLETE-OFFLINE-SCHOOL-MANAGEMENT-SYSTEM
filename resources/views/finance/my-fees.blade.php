@extends('layouts.app')

@section('title', 'Fee Statement & Receipts')

@section('content')
@php $cur = $smsSchool->currency_symbol ?? 'GH₵'; @endphp
<h4 class="fw-bold mb-3" style="color:var(--sms-navy-900);">Fee Statement &amp; Payment History</h4>
<div class="sms-card">
    <table class="table table-hover mb-0">
        <thead><tr><th>Student</th><th>Invoice</th><th>Period</th><th>Net Fee</th><th>Paid</th><th>Balance</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse($invoices as $inv)
            <tr>
                <td class="fw-semibold">{{ $inv->student->full_name }}</td>
                <td><code>{{ $inv->invoice_no }}</code></td>
                <td class="small">{{ $inv->academicYear->name }} ({{ $inv->term->name }})</td>
                <td>{{ $cur }} {{ number_format((float)$inv->net_amount, 2) }}</td>
                <td class="text-success">{{ $cur }} {{ number_format((float)$inv->paid_amount, 2) }}</td>
                <td class="fw-bold text-danger">{{ $cur }} {{ number_format((float)$inv->balance, 2) }}</td>
                <td><span class="badge {{ $inv->status === 'paid' ? 'bg-success' : 'bg-warning text-dark' }}">{{ strtoupper($inv->status) }}</span></td>
                <td class="text-end"><a href="{{ route('finance.invoices.show', $inv) }}" class="btn btn-sm btn-outline-primary">Details &amp; Receipts</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center text-muted py-4">No fee invoices issued yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
