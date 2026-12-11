@extends('layouts.app')

@section('title', 'Invoice ' . $invoice->invoice_no)

@section('content')
@php $cur = $smsSchool->currency_symbol ?? 'GH₵'; @endphp
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Invoice {{ $invoice->invoice_no }} — {{ $invoice->student->full_name }}</h4>
        <div class="small text-muted">{{ $invoice->student->student_id_number }} &middot; {{ $invoice->student->currentClass->name }} &middot; {{ $invoice->academicYear->name }} ({{ $invoice->term->name }})</div>
    </div>
    <a href="{{ route('finance.statement', $invoice->student) }}" class="btn btn-sm btn-outline-secondary">Full Student Statement</a>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="sms-card mb-3">
            <div class="sms-card-header d-flex justify-content-between">
                <span>Fee Breakdown</span>
                <span class="badge {{ $invoice->status === 'paid' ? 'bg-success' : 'bg-danger' }}">{{ strtoupper($invoice->status) }}</span>
            </div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Fee Item</th><th class="text-end">Amount</th></tr></thead>
                <tbody>
                @foreach($invoice->items as $item)
                    <tr><td>{{ $item->description }}</td><td class="text-end">{{ $cur }} {{ number_format((float)$item->amount, 2) }}</td></tr>
                @endforeach
                </tbody>
                <tfoot class="table-light">
                    <tr><th>Gross Total</th><th class="text-end">{{ $cur }} {{ number_format((float)$invoice->gross_amount, 2) }}</th></tr>
                    <tr><th>Discounts / Scholarships</th><th class="text-end text-success">- {{ $cur }} {{ number_format((float)$invoice->discount_amount, 2) }}</th></tr>
                    <tr><th>Net Payable</th><th class="text-end">{{ $cur }} {{ number_format((float)$invoice->net_amount, 2) }}</th></tr>
                    <tr><th>Total Paid</th><th class="text-end text-success">{{ $cur }} {{ number_format((float)$invoice->paid_amount, 2) }}</th></tr>
                    <tr><th>Outstanding Balance</th><th class="text-end text-danger fs-6">{{ $cur }} {{ number_format((float)$invoice->balance, 2) }}</th></tr>
                </tfoot>
            </table>
        </div>

        <div class="sms-card">
            <div class="sms-card-header">Payment History (Immutable Audit Trail)</div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Date</th><th>Receipt</th><th>Method</th><th>Amount</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse($invoice->payments as $pay)
                    <tr>
                        <td class="small">{{ $pay->payment_date->format('d M Y') }}</td>
                        <td><code>{{ $pay->receipt?->receipt_no }}</code></td>
                        <td class="small">{{ $pay->paymentMethod->name }}</td>
                        <td class="fw-bold">{{ $cur }} {{ number_format((float)$pay->amount, 2) }}</td>
                        <td><span class="badge {{ $pay->status === 'completed' ? 'bg-success' : 'bg-danger' }}">{{ strtoupper($pay->status) }}</span></td>
                        <td class="text-end">
                            @if($pay->receipt)
                                <a href="{{ route('finance.receipt', $pay->receipt) }}" class="btn btn-xs btn-outline-primary py-0 px-2 small">Receipt</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">No payments recorded yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-5 d-flex flex-column gap-3">
        @can('finance.collect')
        @if($invoice->status !== 'void')
        <div class="sms-card">
            <div class="sms-card-header bg-success-subtle text-success-emphasis">Record Fee Payment</div>
            <div class="p-3">
                <form action="{{ route('finance.invoices.pay', $invoice) }}" method="POST" class="row g-2">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
                    <div class="col-6"><label class="small fw-medium">Amount ({{ $cur }}) *</label><input type="number" step="0.01" min="0.01" name="amount" value="{{ $invoice->balance > 0 ? $invoice->balance : '' }}" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="small fw-medium">Payment Date *</label><input type="date" name="payment_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="col-12"><label class="small fw-medium">Payment Method *</label><select name="payment_method_id" class="form-select form-select-sm">@foreach($paymentMethods as $pm)<option value="{{ $pm->id }}">{{ $pm->name }}</option>@endforeach</select></div>
                    <div class="col-12"><label class="small fw-medium">External Ref / Cheque / MoMo ID</label><input type="text" name="external_reference" class="form-control form-control-sm" placeholder="Required for Bank/MoMo/Cheque"></div>
                    <div class="col-12"><label class="small fw-medium">Notes</label><input type="text" name="notes" class="form-control form-control-sm"></div>
                    <div class="col-12"><button class="btn btn-success w-100" data-lock-submit><i class="bi bi-check-circle me-1"></i> Post Payment &amp; Issue Receipt</button></div>
                </form>
            </div>
        </div>
        @endif

        <div class="sms-card">
            <div class="sms-card-header">Request Financial Adjustment / Reversal</div>
            <div class="p-3">
                <form action="{{ route('finance.adjustments.store') }}" method="POST" class="row g-2">
                    @csrf
                    <input type="hidden" name="student_invoice_id" value="{{ $invoice->id }}">
                    <div class="col-6">
                        <select name="adjustment_type" class="form-select form-select-sm">
                            <option value="reversal">Payment Reversal</option>
                            <option value="write_off">Fee Write-off</option>
                            <option value="credit_note">Credit Note</option>
                            <option value="debit_note">Debit Note</option>
                        </select>
                    </div>
                    <div class="col-6"><input type="number" step="0.01" name="amount" class="form-control form-control-sm" placeholder="Amount" required></div>
                    @if($invoice->payments->where('status', 'completed')->isNotEmpty())
                        <div class="col-12">
                            <select name="student_payment_id" class="form-select form-select-sm">
                                <option value="">Select Payment (if reversal)</option>
                                @foreach($invoice->payments->where('status', 'completed') as $p)
                                    <option value="{{ $p->id }}">{{ $p->receipt?->receipt_no }} ({{ $cur }} {{ $p->amount }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="col-12"><input type="text" name="reason" class="form-control form-control-sm" placeholder="Authorization reason..." required></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-danger w-100">Submit for Bursar Approval</button></div>
                </form>
            </div>
        </div>
        @endcan
    </div>
</div>
@endsection
