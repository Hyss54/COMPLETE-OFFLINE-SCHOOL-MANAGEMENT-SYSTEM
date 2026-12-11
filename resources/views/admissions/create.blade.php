@extends('layouts.app')

@section('title', 'New Admission Application')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">New Student Admission Application</h4>
    <a href="{{ route('admissions.index') }}" class="btn btn-sm btn-outline-secondary">Back to Applications</a>
</div>

<form action="{{ route('admissions.store') }}" method="POST" enctype="multipart/form-data" data-offline-draft id="admissionCreateForm">
    @csrf
    <div class="sms-card mb-3">
        <div class="sms-card-header">1. Applicant Biodata &amp; Preferred Placement</div>
        <div class="p-3 row g-3">
            <div class="col-md-4"><label class="form-label">First Name *</label><input type="text" name="first_name" value="{{ old('first_name') }}" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label">Middle Name</label><input type="text" name="middle_name" value="{{ old('middle_name') }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Surname *</label><input type="text" name="surname" value="{{ old('surname') }}" class="form-control" required></div>
            <div class="col-md-3">
                <label class="form-label">Gender *</label>
                <select name="gender" class="form-select" required>
                    <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>Male</option>
                    <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Female</option>
                </select>
            </div>
            <div class="col-md-3"><label class="form-label">Date of Birth *</label><input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" class="form-control" required></div>
            <div class="col-md-3"><label class="form-label">Nationality *</label><input type="text" name="nationality" value="{{ old('nationality', 'Ghanaian') }}" class="form-control" required></div>
            <div class="col-md-3"><label class="form-label">Religion (Optional)</label><input type="text" name="religion" value="{{ old('religion') }}" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Residential Address *</label><input type="text" name="residential_address" value="{{ old('residential_address') }}" class="form-control" required></div>
            <div class="col-md-3"><label class="form-label">GPS Address</label><input type="text" name="gps_address" value="{{ old('gps_address') }}" class="form-control" placeholder="e.g. GA-123-4567"></div>
            <div class="col-md-3"><label class="form-label">Previous School</label><input type="text" name="previous_school" value="{{ old('previous_school') }}" class="form-control"></div>
            <div class="col-md-4">
                <label class="form-label">Preferred Class *</label>
                <select name="preferred_class_id" class="form-select" required>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}">{{ $cls->educationalLevel->name }} — {{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">SHS Programme (if applicable)</label>
                <select name="preferred_programme_id" class="form-select">
                    <option value="">Not Applicable</option>
                    @foreach($programmes as $prog)
                        <option value="{{ $prog->id }}">{{ $prog->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Boarding Preference</label>
                <select name="boarding_preference" class="form-select">
                    <option value="day">Day Student</option>
                    <option value="boarding">Boarding Student</option>
                </select>
            </div>
            <div class="col-12"><label class="form-label">Special Educational Support Notes</label><textarea name="special_support_notes" rows="2" class="form-control">{{ old('special_support_notes') }}</textarea></div>
        </div>
    </div>

    <div class="sms-card mb-3">
        <div class="sms-card-header d-flex justify-content-between align-items-center">
            <span>2. Parent / Guardian Information (Multiple Supported)</span>
            <button type="button" class="btn btn-sm btn-outline-primary" id="addGuardianBtn"><i class="bi bi-plus-circle me-1"></i> Add Another Guardian</button>
        </div>
        <div class="p-3" id="guardiansContainer">
            <div class="guardian-row border rounded p-3 mb-2 bg-light">
                <div class="row g-2">
                    <div class="col-md-4"><label class="small fw-medium">Guardian Full Name *</label><input type="text" name="guardians[0][full_name]" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><label class="small fw-medium">Relationship *</label><input type="text" name="guardians[0][relationship]" class="form-control form-control-sm" placeholder="Mother/Father" required></div>
                    <div class="col-md-3"><label class="small fw-medium">Primary Phone *</label><input type="text" name="guardians[0][phone_primary]" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="small fw-medium">Email</label><input type="email" name="guardians[0][email]" class="form-control form-control-sm"></div>
                    <div class="col-md-4"><label class="small fw-medium">Occupation</label><input type="text" name="guardians[0][occupation]" class="form-control form-control-sm"></div>
                    <div class="col-md-4 pt-4">
                        <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="guardians[0][is_emergency_contact]" value="1" checked><label class="form-check-label small">Emergency Contact</label></div>
                        <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="guardians[0][is_authorized_pickup]" value="1" checked><label class="form-check-label small">Authorized Pickup</label></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="sms-card mb-3">
        <div class="sms-card-header">3. Supporting Admission Document (Optional)</div>
        <div class="p-3 row g-3">
            <div class="col-md-4"><label class="form-label">Document Type</label><input type="text" name="document_type" class="form-control" placeholder="Birth Certificate / Previous Report"></div>
            <div class="col-md-8"><label class="form-label">Upload File (PDF, JPG, PNG — Stored Privately)</label><input type="file" name="document_file" class="form-control"></div>
        </div>
    </div>

    <button type="submit" class="btn btn-navy px-4" data-lock-submit><i class="bi bi-send-check me-1"></i> Submit Admission Application</button>
</form>
@endsection

@push('scripts')
<script>
(function () {
    let idx = 1;
    const container = document.getElementById('guardiansContainer');
    document.getElementById('addGuardianBtn')?.addEventListener('click', function () {
        const html = `
        <div class="guardian-row border rounded p-3 mb-2 bg-light">
            <div class="row g-2">
                <div class="col-md-4"><label class="small fw-medium">Guardian Full Name *</label><input type="text" name="guardians[${idx}][full_name]" class="form-control form-control-sm" required></div>
                <div class="col-md-2"><label class="small fw-medium">Relationship *</label><input type="text" name="guardians[${idx}][relationship]" class="form-control form-control-sm" required></div>
                <div class="col-md-3"><label class="small fw-medium">Primary Phone *</label><input type="text" name="guardians[${idx}][phone_primary]" class="form-control form-control-sm" required></div>
                <div class="col-md-3"><label class="small fw-medium">Email</label><input type="email" name="guardians[${idx}][email]" class="form-control form-control-sm"></div>
                <div class="col-md-4"><label class="small fw-medium">Occupation</label><input type="text" name="guardians[${idx}][occupation]" class="form-control form-control-sm"></div>
                <div class="col-md-6 pt-4">
                    <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="guardians[${idx}][is_emergency_contact]" value="1" checked><label class="form-check-label small">Emergency Contact</label></div>
                    <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="guardians[${idx}][is_authorized_pickup]" value="1" checked><label class="form-check-label small">Authorized Pickup</label></div>
                </div>
            </div>
        </div>`;
        container.insertAdjacentHTML('beforeend', html);
        idx++;
    });
})();
</script>
@endpush
