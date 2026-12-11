@extends('layouts.app')

@section('title', 'Boarding Management')

@section('content')
<h4 class="fw-bold mb-3" style="color:var(--sms-navy-900);">Boarding, Dormitories &amp; Roll Calls</h4>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="sms-card mb-3">
            <div class="sms-card-header">Dormitories, Rooms &amp; Beds</div>
            <div class="p-3">
                @forelse($dormitories as $dm)
                    <div class="border rounded p-2 mb-2 small">
                        <strong>{{ $dm->name }}</strong> ({{ ucfirst($dm->gender) }}) &middot; House: {{ $dm->house?->name ?? 'General' }}
                        <div class="mt-1">
                            @foreach($dm->rooms as $rm)
                                <span class="badge bg-light text-dark border me-1">Room {{ $rm->room_number }} ({{ $rm->beds->where('status','available')->count() }}/{{ $rm->beds->count() }} free)</span>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="text-muted small">No dormitories configured yet.</div>
                @endforelse
            </div>
        </div>

        <div class="sms-card mb-3">
            <div class="sms-card-header">Active Boarding Allocations</div>
            <table class="table table-sm mb-0 align-middle">
                <thead><tr><th>Student</th><th>Dormitory &amp; Bed</th><th></th></tr></thead>
                <tbody>
                @forelse($allocations as $al)
                    <tr>
                        <td class="fw-semibold">{{ $al->student->full_name }} ({{ $al->student->currentClass->name }})</td>
                        <td class="small">{{ $al->bed->room->dormitory->name }} &middot; <code>{{ $al->bed->bed_code }}</code></td>
                        <td class="text-end">
                            @can('boarding.manage')
                            <form action="{{ route('boarding.checkout', $al) }}" method="POST">@csrf <button class="btn btn-xs btn-outline-danger py-0 px-2 small">Checkout</button></form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-3">No active bed allocations.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @can('boarding.manage')
    <div class="col-lg-5 d-flex flex-column gap-3">
        <div class="sms-card">
            <div class="sms-card-header">Create Dormitory &amp; Room Beds</div>
            <div class="p-3">
                <form action="{{ route('boarding.dormitories.store') }}" method="POST" class="row g-2 mb-3 border-bottom pb-3">
                    @csrf
                    <div class="col-6"><input type="text" name="name" class="form-control form-control-sm" placeholder="Dormitory Name" required></div>
                    <div class="col-3"><select name="gender" class="form-select form-select-sm"><option value="male">Male</option><option value="female">Female</option></select></div>
                    <div class="col-3"><input type="number" name="capacity" class="form-control form-control-sm" value="40" required></div>
                    <div class="col-12"><select name="house_id" class="form-select form-select-sm"><option value="">Select House</option>@foreach($houses as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach</select></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Create Dormitory</button></div>
                </form>

                <form action="{{ route('boarding.rooms.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-6"><select name="dormitory_id" class="form-select form-select-sm">@foreach($dormitories as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
                    <div class="col-3"><input type="text" name="room_number" class="form-control form-control-sm" placeholder="R101" required></div>
                    <div class="col-3"><input type="number" name="capacity" class="form-control form-control-sm" placeholder="Beds" value="4" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Add Room &amp; Beds</button></div>
                </form>
            </div>
        </div>

        <div class="sms-card">
            <div class="sms-card-header">Allocate Bed to Student</div>
            <div class="p-3">
                <form action="{{ route('boarding.allocate') }}" method="POST" class="row g-2">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                    <input type="hidden" name="term_id" value="{{ $activeTerm?->id }}">
                    <div class="col-12"><select name="student_id" class="form-select form-select-sm">@foreach($students as $st)<option value="{{ $st->id }}">{{ $st->student_id_number }} - {{ $st->full_name }}</option>@endforeach</select></div>
                    <div class="col-12"><select name="dormitory_bed_id" class="form-select form-select-sm">@foreach($availableBeds as $b)<option value="{{ $b->id }}">{{ $b->room->dormitory->name }} — {{ $b->bed_code }}</option>@endforeach</select></div>
                    <div class="col-12"><button class="btn btn-sm btn-success w-100">Allocate Bed</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>
@endsection
