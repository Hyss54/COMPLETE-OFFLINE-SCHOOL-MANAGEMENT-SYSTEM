@extends('layouts.app')

@section('title', 'Staff & HR Management')

@section('content')
@php $cur = $smsSchool->currency_symbol ?? 'GH₵'; @endphp
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">Staff &amp; Human Resource Management</h4>
        <div class="text-muted small">Staff profiles, qualifications, leave workflows, appraisals, and restricted payroll records.</div>
    </div>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link {{ $tab === 'staff' ? 'active fw-semibold' : '' }}" href="{{ route('hr.index', ['tab' => 'staff']) }}">Staff Directory</a></li>
    <li class="nav-item"><a class="nav-link {{ $tab === 'leave' ? 'active fw-semibold' : '' }}" href="{{ route('hr.index', ['tab' => 'leave']) }}">Leave Management</a></li>
    @can('hr.payroll')
        <li class="nav-item"><a class="nav-link {{ $tab === 'payroll' ? 'active fw-semibold' : '' }}" href="{{ route('hr.index', ['tab' => 'payroll']) }}">Restricted Payroll</a></li>
    @endcan
</ul>

@if($tab === 'staff')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="sms-card">
            <div class="p-3 border-bottom">
                <form method="GET" class="row g-2">
                    <div class="col-md-6"><input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Staff ID or Name..."></div>
                    <div class="col-md-4"><select name="category" class="form-select form-select-sm"><option value="">All Categories</option><option value="teaching">Teaching</option><option value="non_teaching">Non-Teaching</option></select></div>
                    <div class="col-md-2"><button class="btn btn-sm btn-navy w-100">Filter</button></div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 align-middle">
                    <thead><tr><th>Staff ID</th><th>Name</th><th>Position &amp; Dept</th><th>Category</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse($staffList as $st)
                        <tr>
                            <td><code>{{ $st->staff_id_number }}</code></td>
                            <td class="fw-semibold">{{ $st->full_name }}<div class="small text-muted">{{ $st->phone }}</div></td>
                            <td class="small">{{ $st->position->title }}<div class="text-muted">{{ $st->department?->name ?? '—' }}</div></td>
                            <td class="small">{{ ucfirst(str_replace('_',' ',$st->staff_category)) }}</td>
                            <td><span class="badge bg-success">{{ strtoupper($st->employment_status) }}</span></td>
                            <td class="text-end"><a href="{{ route('hr.show', $st) }}" class="btn btn-sm btn-outline-primary">Profile</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No staff members registered yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @can('hr.manage')
    <div class="col-lg-4">
        <div class="sms-card">
            <div class="sms-card-header">Register Staff Member</div>
            <div class="p-3">
                <form action="{{ route('hr.staff.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-6"><input type="text" name="first_name" class="form-control form-control-sm" placeholder="First Name *" required></div>
                    <div class="col-6"><input type="text" name="surname" class="form-control form-control-sm" placeholder="Surname *" required></div>
                    <div class="col-4"><select name="gender" class="form-select form-select-sm"><option value="male">Male</option><option value="female">Female</option></select></div>
                    <div class="col-8"><input type="text" name="phone" class="form-control form-control-sm" placeholder="Phone *" required></div>
                    <div class="col-12"><input type="email" name="email" class="form-control form-control-sm" placeholder="Email"></div>
                    <div class="col-12"><input type="text" name="residential_address" class="form-control form-control-sm" placeholder="Residential Address *" required></div>
                    <div class="col-6"><select name="department_id" class="form-select form-select-sm"><option value="">Department</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
                    <div class="col-6"><select name="staff_position_id" class="form-select form-select-sm" required>@foreach($positions as $p)<option value="{{ $p->id }}">{{ $p->title }}</option>@endforeach</select></div>
                    <div class="col-6"><select name="staff_category" class="form-select form-select-sm"><option value="teaching">Teaching</option><option value="non_teaching">Non-Teaching</option></select></div>
                    <div class="col-6"><input type="date" name="employment_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="col-12 form-check ms-2"><input type="checkbox" name="create_user_account" value="1" class="form-check-input" id="mkUser"><label for="mkUser" class="form-check-label small">Create System Login Account</label></div>
                    <div class="col-12"><select name="role_id" class="form-select form-select-sm"><option value="">Select Role (if creating login)</option>@foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Register Staff</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>

@elseif($tab === 'leave')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="sms-card">
            <div class="sms-card-header">Leave Applications</div>
            <table class="table table-sm mb-0 align-middle">
                <thead><tr><th>Staff</th><th>Type</th><th>Dates</th><th>Days</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse($leaveApplications as $lv)
                    <tr>
                        <td class="fw-semibold">{{ $lv->staff->full_name }}</td>
                        <td class="small">{{ $lv->leaveType->name }}</td>
                        <td class="small">{{ $lv->start_date->format('d M') }} – {{ $lv->end_date->format('d M Y') }}</td>
                        <td>{{ $lv->days_requested }}</td>
                        <td><span class="badge {{ $lv->status === 'approved' ? 'bg-success' : ($lv->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ strtoupper($lv->status) }}</span></td>
                        <td class="text-end">
                            @if($lv->status === 'pending' && auth()->user()->can('hr.manage'))
                                <form action="{{ route('hr.leave.act', $lv) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button name="status" value="approved" class="btn btn-xs btn-success py-0 px-2 small">Approve</button>
                                    <button name="status" value="rejected" class="btn btn-xs btn-outline-danger py-0 px-2 small">Reject</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">No leave applications.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="sms-card">
            <div class="sms-card-header">Submit Leave Application</div>
            <div class="p-3">
                <form action="{{ route('hr.leave.apply') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12"><select name="staff_id" class="form-select form-select-sm">@foreach($allStaff as $s)<option value="{{ $s->id }}">{{ $s->full_name }}</option>@endforeach</select></div>
                    <div class="col-12"><select name="leave_type_id" class="form-select form-select-sm">@foreach($leaveTypes as $lt)<option value="{{ $lt->id }}">{{ $lt->name }}</option>@endforeach</select></div>
                    <div class="col-6"><input type="date" name="start_date" class="form-control form-control-sm" required></div>
                    <div class="col-6"><input type="date" name="end_date" class="form-control form-control-sm" required></div>
                    <div class="col-4"><input type="number" name="days_requested" class="form-control form-control-sm" placeholder="Days" min="1" required></div>
                    <div class="col-8"><input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Submit Leave Request</button></div>
                </form>
            </div>
        </div>
    </div>
</div>

@elseif($tab === 'payroll')
@can('hr.payroll')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="sms-card">
            <div class="sms-card-header">Restricted Payroll Records</div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Staff</th><th>Period</th><th>Basic</th><th>Allowances</th><th>Deductions</th><th>Net Salary</th></tr></thead>
                <tbody>
                @forelse($payrollRecords as $pr)
                    <tr>
                        <td class="fw-semibold">{{ $pr->staff->full_name }}</td>
                        <td>{{ $pr->pay_month }}/{{ $pr->pay_year }}</td>
                        <td>{{ $cur }} {{ number_format((float)$pr->basic_salary, 2) }}</td>
                        <td>{{ $cur }} {{ number_format((float)$pr->allowances, 2) }}</td>
                        <td>{{ $cur }} {{ number_format((float)$pr->deductions, 2) }}</td>
                        <td class="fw-bold">{{ $cur }} {{ number_format((float)$pr->net_salary, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">No payroll entries yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="sms-card">
            <div class="sms-card-header">Record Monthly Payroll</div>
            <div class="p-3">
                <form action="{{ route('hr.payroll.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12"><select name="staff_id" class="form-select form-select-sm">@foreach($allStaff as $s)<option value="{{ $s->id }}">{{ $s->full_name }}</option>@endforeach</select></div>
                    <div class="col-6"><input type="number" name="pay_month" value="{{ now()->month }}" min="1" max="12" class="form-control form-control-sm" required></div>
                    <div class="col-6"><input type="number" name="pay_year" value="{{ now()->year }}" class="form-control form-control-sm" required></div>
                    <div class="col-4"><input type="number" step="0.01" name="basic_salary" class="form-control form-control-sm" placeholder="Basic" required></div>
                    <div class="col-4"><input type="number" step="0.01" name="allowances" class="form-control form-control-sm" placeholder="Allow" value="0"></div>
                    <div class="col-4"><input type="number" step="0.01" name="deductions" class="form-control form-control-sm" placeholder="Deduct" value="0"></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Save Payroll</button></div>
                </form>
            </div>
        </div>
    </div>
</div>
@endcan
@endif
@endsection
