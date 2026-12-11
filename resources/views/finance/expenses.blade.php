@extends('layouts.app')

@section('title', 'Expenses & Vouchers')

@section('content')
@php $cur = $smsSchool->currency_symbol ?? 'GH₵'; @endphp
<h4 class="fw-bold mb-3" style="color:var(--sms-navy-900);">Institutional Expenditure &amp; Expense Vouchers</h4>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="sms-card">
            <div class="sms-card-header">Expense Vouchers</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle">
                    <thead><tr><th>Voucher</th><th>Date</th><th>Category</th><th>Description</th><th>Amount</th><th>Status</th><th class="text-end">Workflow</th></tr></thead>
                    <tbody>
                    @forelse($expenses as $ex)
                        <tr>
                            <td><code>{{ $ex->voucher_no }}</code></td>
                            <td class="small">{{ $ex->expense_date->format('d M Y') }}</td>
                            <td class="small">{{ $ex->category->name }}</td>
                            <td class="small">{{ $ex->description }}</td>
                            <td class="fw-bold">{{ $cur }} {{ number_format((float)$ex->amount, 2) }}</td>
                            <td><span class="badge {{ $ex->status === 'paid' ? 'bg-success' : ($ex->status === 'approved' ? 'bg-primary' : ($ex->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark')) }}">{{ strtoupper($ex->status) }}</span></td>
                            <td class="text-end text-nowrap">
                                @if($ex->status === 'pending')
                                    @can('finance.approve_adjustments')
                                        <form action="{{ route('finance.expenses.process', $ex) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button name="action" value="approve" class="btn btn-xs btn-success py-0 px-2 small">Approve</button>
                                            <button name="action" value="reject" class="btn btn-xs btn-outline-danger py-0 px-2 small">Reject</button>
                                        </form>
                                    @endcan
                                @elseif($ex->status === 'approved')
                                    @can('finance.expenses')
                                        <form action="{{ route('finance.expenses.process', $ex) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button name="action" value="pay" class="btn btn-xs btn-navy py-0 px-2 small">Mark Paid</button>
                                        </form>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No expense vouchers recorded yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4 d-flex flex-column gap-3">
        @can('finance.expenses')
        <div class="sms-card">
            <div class="sms-card-header">Submit Expense Voucher</div>
            <div class="p-3">
                <form action="{{ route('finance.expenses.store') }}" method="POST" enctype="multipart/form-data" class="row g-2">
                    @csrf
                    <div class="col-6"><select name="expense_category_id" class="form-select form-select-sm">@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div class="col-6"><select name="supplier_id" class="form-select form-select-sm"><option value="">No Supplier</option>@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                    <div class="col-6"><input type="date" name="expense_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="col-6"><input type="number" step="0.01" name="amount" class="form-control form-control-sm" placeholder="Amount ({{ $cur }})" required></div>
                    <div class="col-12"><select name="payment_method_id" class="form-select form-select-sm">@foreach($paymentMethods as $pm)<option value="{{ $pm->id }}">{{ $pm->name }}</option>@endforeach</select></div>
                    <div class="col-12"><textarea name="description" rows="2" class="form-control form-control-sm" placeholder="Expense purpose..." required></textarea></div>
                    <div class="col-12"><input type="file" name="supporting_doc" class="form-control form-control-sm"></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Submit Voucher</button></div>
                </form>
            </div>
        </div>

        <div class="sms-card">
            <div class="sms-card-header">Add Supplier</div>
            <div class="p-3">
                <form action="{{ route('finance.suppliers.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-7"><input type="text" name="name" class="form-control form-control-sm" placeholder="Supplier Name" required></div>
                    <div class="col-5"><input type="text" name="phone" class="form-control form-control-sm" placeholder="Phone" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Save Supplier</button></div>
                </form>
            </div>
        </div>
        @endcan
    </div>
</div>
@endsection
