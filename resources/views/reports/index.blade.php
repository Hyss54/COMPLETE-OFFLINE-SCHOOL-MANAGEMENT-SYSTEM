@extends('layouts.app')

@section('title', 'Institutional Reports Center')

@section('content')
<h4 class="fw-bold mb-3" style="color:var(--sms-navy-900);">Institutional Reporting &amp; Document Export Center</h4>
<div class="row g-3">
    @can('students.view')
    <div class="col-md-6">
        <div class="sms-card p-3 h-100">
            <h6 class="fw-bold"><i class="bi bi-people me-2"></i>Student Registers &amp; Graduation Lists</h6>
            <form action="{{ route('reports.students') }}" method="GET" class="row g-2 mt-2">
                <div class="col-6"><select name="class_id" class="form-select form-select-sm"><option value="">All Classes</option>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                <div class="col-6"><select name="status" class="form-select form-select-sm"><option value="">All Statuses</option><option value="active">Active</option><option value="graduated">Graduated</option></select></div>
                <div class="col-6"><button name="format" value="pdf" class="btn btn-sm btn-navy w-100">Export PDF</button></div>
                <div class="col-6"><button name="format" value="csv" class="btn btn-sm btn-outline-success w-100">Export CSV / Excel</button></div>
            </form>
        </div>
    </div>
    @endcan

    @can('finance.view')
    <div class="col-md-6">
        <div class="sms-card p-3 h-100">
            <h6 class="fw-bold"><i class="bi bi-cash-stack me-2"></i>Financial Reports &amp; Cashbook</h6>
            <p class="small text-muted">Collections, debtors, income/expenditure statements, and invoice balances.</p>
            <div class="d-flex gap-2">
                <a href="{{ route('reports.finance') }}" target="_blank" class="btn btn-sm btn-navy">Finance Summary PDF</a>
                <a href="{{ route('finance.reports') }}" class="btn btn-sm btn-outline-primary">Cashbook &amp; CSVs</a>
            </div>
        </div>
    </div>
    @endcan

    @can('hr.view')
    <div class="col-md-4">
        <div class="sms-card p-3 h-100">
            <h6 class="fw-bold"><i class="bi bi-person-badge me-2"></i>Staff &amp; HR Directory</h6>
            <p class="small text-muted">Complete teaching &amp; non-teaching staff roster export.</p>
            <a href="{{ route('reports.staff') }}" class="btn btn-sm btn-outline-success">Export Staff CSV</a>
        </div>
    </div>
    @endcan

    @can('inventory.view')
    <div class="col-md-4">
        <div class="sms-card p-3 h-100">
            <h6 class="fw-bold"><i class="bi bi-box-seam me-2"></i>Inventory Stock Report</h6>
            <p class="small text-muted">Stock balances, reorder levels, and unit valuation.</p>
            <a href="{{ route('reports.inventory') }}" class="btn btn-sm btn-outline-success">Export Inventory CSV</a>
        </div>
    </div>
    @endcan

    @can('discipline.view')
    <div class="col-md-4">
        <div class="sms-card p-3 h-100">
            <h6 class="fw-bold"><i class="bi bi-shield-exclamation me-2"></i>Disciplinary Report</h6>
            <p class="small text-muted">Restricted conduct incident log export.</p>
            <a href="{{ route('reports.discipline') }}" class="btn btn-sm btn-outline-danger">Export Discipline CSV</a>
        </div>
    </div>
    @endcan
</div>
@endsection
