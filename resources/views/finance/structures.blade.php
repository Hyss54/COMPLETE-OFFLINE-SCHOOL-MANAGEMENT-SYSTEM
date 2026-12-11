@extends('layouts.app')

@section('title', 'Fee Structures')

@section('content')
@php $cur = $smsSchool->currency_symbol ?? 'GH₵'; @endphp
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">Fee Categories &amp; Term Fee Structures</h4>
    <a href="{{ route('finance.index') }}" class="btn btn-sm btn-outline-secondary">Back to Billing</a>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="sms-card mb-3">
            <div class="sms-card-header">Configured Fee Structures</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Year / Term</th><th>Level / Class</th><th>Boarding</th><th>Category</th><th>Amount</th></tr></thead>
                    <tbody>
                    @forelse($structures as $fs)
                        <tr>
                            <td class="small">{{ $fs->academicYear->code }} &middot; {{ $fs->term->name }}</td>
                            <td class="small fw-semibold">{{ $fs->educationalLevel->name }} {{ $fs->schoolClass ? "({$fs->schoolClass->name})" : '(All)' }}</td>
                            <td class="small">{{ ucfirst($fs->boarding_status) }}</td>
                            <td>{{ $fs->feeCategory->name }}</td>
                            <td class="fw-bold">{{ $cur }} {{ number_format((float)$fs->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No fee structures defined yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @can('finance.collect')
    <div class="col-lg-4 d-flex flex-column gap-3">
        <div class="sms-card">
            <div class="sms-card-header">Add Fee Structure Item</div>
            <div class="p-3">
                <form action="{{ route('finance.structures.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-6"><label class="small">Year</label><select name="academic_year_id" class="form-select form-select-sm">@foreach($academicYears as $y)<option value="{{ $y->id }}" {{ $y->is_current ? 'selected' : '' }}>{{ $y->name }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="small">Term</label><select name="term_id" class="form-select form-select-sm">@foreach($terms as $t)<option value="{{ $t->id }}" {{ $t->is_current ? 'selected' : '' }}>{{ $t->name }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="small">Level</label><select name="educational_level_id" class="form-select form-select-sm">@foreach($levels as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="small">Specific Class</label><select name="class_id" class="form-select form-select-sm"><option value="">All Classes in Level</option>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="small">Boarding</label><select name="boarding_status" class="form-select form-select-sm"><option value="all">All</option><option value="day">Day Only</option><option value="boarding">Boarding Only</option></select></div>
                    <div class="col-6"><label class="small">Fee Category</label><select name="fee_category_id" class="form-select form-select-sm">@foreach($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->name }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="small">Amount ({{ $cur }})</label><input type="number" step="0.01" name="amount" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="small">Due Date</label><input type="date" name="due_date" class="form-control form-control-sm"></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Save Fee Item</button></div>
                </form>
            </div>
        </div>

        <div class="sms-card">
            <div class="sms-card-header">Add Fee Category</div>
            <div class="p-3">
                <form action="{{ route('finance.categories.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-8"><input type="text" name="name" class="form-control form-control-sm" placeholder="Category Name" required></div>
                    <div class="col-4"><input type="text" name="code" class="form-control form-control-sm" placeholder="Code" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Add Category</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>
@endsection
