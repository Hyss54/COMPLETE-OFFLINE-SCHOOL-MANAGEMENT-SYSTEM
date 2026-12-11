@extends('layouts.app')

@section('title', 'Direct Student Registration')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">Direct Student Registration</h4>
    <a href="{{ route('students.index') }}" class="btn btn-sm btn-outline-secondary">Back to Directory</a>
</div>

<form action="{{ route('students.store') }}" method="POST" enctype="multipart/form-data" data-offline-draft id="studentDirectForm">
    @csrf
    <div class="sms-card mb-3">
        <div class="sms-card-header">Student Biodata &amp; Placement</div>
        <div class="p-3 row g-3">
            <div class="col-md-4"><label class="form-label">First Name *</label><input type="text" name="first_name" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label">Middle Name</label><input type="text" name="middle_name" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Surname *</label><input type="text" name="surname" class="form-control" required></div>
            <div class="col-md-3"><label class="form-label">Gender *</label><select name="gender" class="form-select"><option value="male">Male</option><option value="female">Female</option></select></div>
            <div class="col-md-3"><label class="form-label">Date of Birth *</label><input type="date" name="date_of_birth" class="form-control" required></div>
            <div class="col-md-3"><label class="form-label">Nationality *</label><input type="text" name="nationality" value="Ghanaian" class="form-control" required></div>
            <div class="col-md-3"><label class="form-label">Admission Date *</label><input type="date" name="admission_date" value="{{ now()->toDateString() }}" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Residential Address *</label><input type="text" name="residential_address" class="form-control" required></div>
            <div class="col-md-3"><label class="form-label">GPS Address</label><input type="text" name="gps_address" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">Passport Photo</label><input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp"></div>
            <div class="col-md-3"><label class="form-label">Academic Year *</label><select name="academic_year_id" class="form-select">@foreach($academicYears as $yr)<option value="{{ $yr->id }}" {{ $yr->is_current ? 'selected' : '' }}>{{ $yr->name }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Term *</label><select name="term_id" class="form-select">@foreach($terms as $tm)<option value="{{ $tm->id }}" {{ $tm->is_current ? 'selected' : '' }}>{{ $tm->name }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Class *</label><select name="current_class_id" class="form-select">@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Stream / Arm</label><select name="current_stream_id" class="form-select"><option value="">None</option>@foreach($streams as $s)<option value="{{ $s->id }}">{{ $s->schoolClass->code }} - {{ $s->name }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">SHS Programme</label><select name="current_programme_id" class="form-select"><option value="">None</option>@foreach($programmes as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">House</label><select name="house_id" class="form-select"><option value="">None</option>@foreach($houses as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">Boarding Status</label><select name="boarding_status" class="form-select"><option value="day">Day</option><option value="boarding">Boarding</option></select></div>
        </div>
    </div>

    <div class="sms-card mb-3">
        <div class="sms-card-header">Primary Guardian (Optional at Initial Entry)</div>
        <div class="p-3 row g-3">
            <div class="col-md-4"><label class="form-label">Guardian Name</label><input type="text" name="guardian_name" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">Relationship</label><input type="text" name="guardian_relationship" class="form-control" placeholder="Mother/Father"></div>
            <div class="col-md-3"><label class="form-label">Phone</label><input type="text" name="guardian_phone" class="form-control"></div>
            <div class="col-md-2"><label class="form-label">Occupation</label><input type="text" name="guardian_occupation" class="form-control"></div>
        </div>
    </div>

    <button type="submit" class="btn btn-navy px-4" data-lock-submit>Register Student &amp; Issue Permanent ID</button>
</form>
@endsection
