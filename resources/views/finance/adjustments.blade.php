@extends('layouts.app')

@section('title', 'Financial Adjustments & Reversals')

@section('content')
@php $cur = $smsSchool->currency_symbol ?? 'GH₵'; @endphp
<h4 class="fw-bold mb-3" style="color:var(--sms-navy-900);">Financial Adjustments &amp; Reversal Approvals</h4>
<div class="sms-card">
    <table class="table table-sm mb-0 align-middle">
        <thead><tr><th>ID</th><th>Type</th><th>Student / Invoice</th><th>Amount</th><th>Reason</th><th>Requested By</th><th>Status</th><th class="text-end">Action</th></tr></thead>
        <tbody>
        @forelse($adjustments as $adj)
            <tr>
                <td>#{{ $adj->id }}</td>
                <td><span class="badge bg-light text-dark border">{{ strtoupper(str_replace('_',' ',$adj->adjustment_type)) }}</span></td>
                <td class="small">{{ $adj->invoice?->invoice_no }} ({{ $adj->invoice?->student?->full_name }})</td>
                <td class="fw-bold">{{ $cur }} {{ number_format((float)$adj->amount, 2) }}</td>
                <td class="small">{{ $adj->reason }}</td>
                <td class="small">{{ $adj->requester->full_name }}</td>
                <td><span class="badge {{ $adj->status === 'approved' ? 'bg-success' : ($adj->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ strtoupper($adj->status) }}</span></td>
                <td class="text-end text-nowrap">
                    @if($adj->status === 'pending')
                        @can('finance.approve_adjustments')
                            <form action="{{ route('finance.adjustments.act', $adj) }}" method="POST" class="d-inline">
                                @csrf
                                <button name="decision" value="approved" class="btn btn-sm btn-success">Approve</button>
                                <button name="decision" value="rejected" class="btn btn-sm btn-outline-danger">Reject</button>
                            </form>
                        @endcan
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center text-muted py-4">No financial adjustments recorded.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
