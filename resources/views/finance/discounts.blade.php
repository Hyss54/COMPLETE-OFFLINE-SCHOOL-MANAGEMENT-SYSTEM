@extends('layouts.app')

@section('title', 'Scholarships & Discounts')

@section('content')
@php $cur = $smsSchool->currency_symbol ?? 'GH₵'; @endphp
<h4 class="fw-bold mb-3" style="color:var(--sms-navy-900);">Scholarships &amp; Fee Discounts</h4>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="sms-card mb-3">
            <div class="sms-card-header">Scholarship Schemes</div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Code</th><th>Name</th><th>Coverage</th><th>Sponsor</th></tr></thead>
                <tbody>
                @foreach($scholarships as $sc)
                    <tr><td><code>{{ $sc->code }}</code></td><td class="fw-semibold">{{ $sc->name }}</td><td>{{ $sc->coverage_type === 'percentage' ? "{$sc->coverage_value}%" : "{$cur} {$sc->coverage_value}" }}</td><td class="small">{{ $sc->sponsor_name }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="sms-card">
            <div class="sms-card-header">Student Discounts &amp; Awards</div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Student</th><th>Type</th><th>Value</th><th>Reason</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($discounts as $d)
                    <tr><td class="fw-semibold">{{ $d->student->full_name }}</td><td class="small">{{ ucfirst($d->discount_type) }}</td><td>{{ $d->discount_type === 'percentage' ? "{$d->value}%" : "{$cur} {$d->value}" }}</td><td class="small">{{ $d->reason }}</td><td><span class="badge bg-success">{{ strtoupper($d->status) }}</span></td></tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">No student discounts granted yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-5 d-flex flex-column gap-3">
        <div class="sms-card">
            <div class="sms-card-header">Grant Student Discount / Scholarship</div>
            <div class="p-3">
                <form action="{{ route('finance.discounts.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12"><select name="student_id" class="form-select form-select-sm">@foreach($students as $st)<option value="{{ $st->id }}">{{ $st->student_id_number }} — {{ $st->full_name }}</option>@endforeach</select></div>
                    <div class="col-6"><select name="academic_year_id" class="form-select form-select-sm">@foreach($academicYears as $y)<option value="{{ $y->id }}" {{ $y->is_current ? 'selected' : '' }}>{{ $y->name }}</option>@endforeach</select></div>
                    <div class="col-6"><select name="term_id" class="form-select form-select-sm">@foreach($terms as $t)<option value="{{ $t->id }}" {{ $t->is_current ? 'selected' : '' }}>{{ $t->name }}</option>@endforeach</select></div>
                    <div class="col-6"><select name="discount_type" class="form-select form-select-sm"><option value="percentage">Percentage (%)</option><option value="fixed_amount">Fixed Amount ({{ $cur }})</option></select></div>
                    <div class="col-6"><input type="number" step="0.01" name="value" class="form-control form-control-sm" placeholder="Value" required></div>
                    <div class="col-12"><input type="text" name="reason" class="form-control form-control-sm" placeholder="Justification" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Approve &amp; Grant Discount</button></div>
                </form>
            </div>
        </div>
        <div class="sms-card">
            <div class="sms-card-header">Create Scholarship Program</div>
            <div class="p-3">
                <form action="{{ route('finance.scholarships.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-8"><input type="text" name="name" class="form-control form-control-sm" placeholder="Scholarship Name" required></div>
                    <div class="col-4"><input type="text" name="code" class="form-control form-control-sm" placeholder="Code" required></div>
                    <div class="col-6"><select name="coverage_type" class="form-select form-select-sm"><option value="percentage">Percentage</option><option value="fixed_amount">Fixed Amount</option></select></div>
                    <div class="col-6"><input type="number" step="0.01" name="coverage_value" class="form-control form-control-sm" placeholder="Value" required></div>
                    <div class="col-12"><input type="text" name="sponsor_name" class="form-control form-control-sm" placeholder="Sponsor"></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Add Scholarship</button></div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
