@extends('layouts.app')

@section('title', 'Transport Management')

@section('content')
@php $cur = $smsSchool->currency_symbol ?? 'GH₵'; @endphp
<h4 class="fw-bold mb-3" style="color:var(--sms-navy-900);">School Transport &amp; Fleet Management</h4>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="sms-card mb-3">
            <div class="sms-card-header">Bus Routes &amp; Stops</div>
            <div class="p-3">
                @forelse($routes as $rt)
                    <div class="border rounded p-2 mb-2 small">
                        <strong>{{ $rt->route_name }}</strong> (<code>{{ $rt->route_code }}</code>) &middot; Fee: {{ $cur }} {{ number_format((float)$rt->term_fee, 2) }}
                        <div class="text-muted">Bus: {{ $rt->vehicle?->registration_no ?? 'Unassigned' }} &middot; Driver: {{ $rt->driver?->full_name ?? 'Unassigned' }}</div>
                        @if($rt->stops->isNotEmpty())
                            <div class="mt-1">Stops: {{ $rt->stops->pluck('stop_name')->implode(' → ') }}</div>
                        @endif
                    </div>
                @empty
                    <div class="text-muted small">No transport routes defined yet.</div>
                @endforelse
            </div>
        </div>

        <div class="sms-card mb-3">
            <div class="sms-card-header">Student Bus Allocations</div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Student</th><th>Class</th><th>Route</th><th>Stop</th></tr></thead>
                <tbody>
                @forelse($assignments as $as)
                    <tr><td class="fw-semibold">{{ $as->student->full_name }}</td><td class="small">{{ $as->student->currentClass->name }}</td><td class="small">{{ $as->route->route_name }}</td><td class="small">{{ $as->stop?->stop_name ?? '—' }}</td></tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-3">No students assigned to transport yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="sms-card">
            <div class="sms-card-header">Recent Fuel &amp; Maintenance</div>
            <div class="p-3 small">
                @foreach($fuelLogs as $fl)<div class="border-bottom py-1"><strong>Fuel:</strong> {{ $fl->vehicle->registration_no }} &middot; {{ $fl->liters }}L ({{ $cur }} {{ $fl->cost }}) on {{ $fl->fuel_date->format('d M') }}</div>@endforeach
                @foreach($maintenanceLogs as $ml)<div class="border-bottom py-1"><strong>Maint:</strong> {{ $ml->vehicle->registration_no }} &middot; {{ $ml->description }} ({{ $cur }} {{ $ml->cost }})</div>@endforeach
            </div>
        </div>
    </div>

    @can('transport.manage')
    <div class="col-lg-5 d-flex flex-column gap-3">
        <div class="sms-card">
            <div class="sms-card-header">Add Vehicle &amp; Driver</div>
            <div class="p-3">
                <form action="{{ route('transport.vehicles.store') }}" method="POST" class="row g-2 mb-3 border-bottom pb-3">
                    @csrf
                    <div class="col-4"><input type="text" name="registration_no" class="form-control form-control-sm" placeholder="GR-1020" required></div>
                    <div class="col-5"><input type="text" name="vehicle_name" class="form-control form-control-sm" placeholder="Coaster Bus" required></div>
                    <div class="col-3"><input type="number" name="capacity" class="form-control form-control-sm" placeholder="Seats" value="35" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Add Vehicle</button></div>
                </form>
                <form action="{{ route('transport.drivers.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-6"><input type="text" name="full_name" class="form-control form-control-sm" placeholder="Driver Name" required></div>
                    <div class="col-6"><input type="text" name="phone" class="form-control form-control-sm" placeholder="Phone" required></div>
                    <div class="col-6"><input type="text" name="license_no" class="form-control form-control-sm" placeholder="License No" required></div>
                    <div class="col-6"><input type="date" name="license_expiry" class="form-control form-control-sm" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Add Driver</button></div>
                </form>
            </div>
        </div>

        <div class="sms-card">
            <div class="sms-card-header">Create Route &amp; Assign Student</div>
            <div class="p-3">
                <form action="{{ route('transport.routes.store') }}" method="POST" class="row g-2 mb-3 border-bottom pb-3">
                    @csrf
                    <div class="col-8"><input type="text" name="route_name" class="form-control form-control-sm" placeholder="Route Name" required></div>
                    <div class="col-4"><input type="text" name="route_code" class="form-control form-control-sm" placeholder="RT-01" required></div>
                    <div class="col-6"><select name="vehicle_id" class="form-select form-select-sm"><option value="">Vehicle</option>@foreach($vehicles as $v)<option value="{{ $v->id }}">{{ $v->registration_no }}</option>@endforeach</select></div>
                    <div class="col-6"><input type="number" step="0.01" name="term_fee" class="form-control form-control-sm" placeholder="Term Fee" value="350"></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Save Route</button></div>
                </form>

                <form action="{{ route('transport.assign') }}" method="POST" class="row g-2">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                    <input type="hidden" name="term_id" value="{{ $activeTerm?->id }}">
                    <div class="col-6"><select name="student_id" class="form-select form-select-sm">@foreach($students as $st)<option value="{{ $st->id }}">{{ $st->full_name }}</option>@endforeach</select></div>
                    <div class="col-6"><select name="transport_route_id" class="form-select form-select-sm">@foreach($routes as $r)<option value="{{ $r->id }}">{{ $r->route_name }}</option>@endforeach</select></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-success w-100">Assign Student to Bus</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>
@endsection
