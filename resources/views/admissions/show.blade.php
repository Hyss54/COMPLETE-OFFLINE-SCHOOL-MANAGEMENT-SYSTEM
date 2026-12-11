@extends('layouts.app')

@section('title', 'Application ' . $admission->application_no)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">Application {{ $admission->application_no }} — {{ $admission->full_name }}</h4>
        <span class="badge {{ $admission->status === 'enrolled' ? 'bg-success' : ($admission->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">
            Status: {{ strtoupper(str_replace('_', ' ', $admission->status)) }}
        </span>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admissions.pdf', $admission) }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-earmark-pdf me-1"></i> Print Admission Form PDF</a>
        <a href="{{ route('admissions.index') }}" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="sms-card mb-3">
            <div class="sms-card-header">Applicant Details</div>
            <div class="p-3 small">
                <dl class="row mb-0">
                    <dt class="col-sm-4 text-muted">Full Name</dt><dd class="col-sm-8 fw-semibold">{{ $admission->full_name }}</dd>
                    <dt class="col-sm-4 text-muted">Gender / DOB</dt><dd class="col-sm-8">{{ ucfirst($admission->gender) }} &middot; {{ $admission->date_of_birth->format('d M Y') }}</dd>
                    <dt class="col-sm-4 text-muted">Nationality</dt><dd class="col-sm-8">{{ $admission->nationality }}</dd>
                    <dt class="col-sm-4 text-muted">Address / GPS</dt><dd class="col-sm-8">{{ $admission->residential_address }} {{ $admission->gps_address ? "({$admission->gps_address})" : '' }}</dd>
                    <dt class="col-sm-4 text-muted">Previous School</dt><dd class="col-sm-8">{{ $admission->previous_school ?? '—' }}</dd>
                    <dt class="col-sm-4 text-muted">Preferred Class</dt><dd class="col-sm-8 fw-semibold">{{ $admission->preferredLevel->name }} — {{ $admission->preferredClass->name }}</dd>
                    <dt class="col-sm-4 text-muted">Boarding</dt><dd class="col-sm-8">{{ ucfirst($admission->boarding_preference) }}</dd>
                </dl>
            </div>
        </div>

        <div class="sms-card mb-3">
            <div class="sms-card-header">Guardians &amp; Authorized Pickups</div>
            <div class="p-3">
                @foreach($admission->guardian_payload ?? [] as $g)
                    <div class="border rounded p-2 mb-2 small">
                        <strong>{{ $g['full_name'] ?? '' }}</strong> ({{ $g['relationship'] ?? '' }}) &middot; {{ $g['phone_primary'] ?? '' }}
                        <div class="text-muted">{{ $g['occupation'] ?? '' }} {{ !empty($g['is_authorized_pickup']) ? '· Authorized Pickup' : '' }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="sms-card">
            <div class="sms-card-header">Uploaded Documents</div>
            <div class="p-3">
                @forelse($admission->documents as $doc)
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                        <span><strong>{{ $doc->document_type }}:</strong> {{ $doc->title }}</span>
                        <a href="{{ route('students.documents.download', $doc) }}" target="_blank" class="btn btn-sm btn-outline-secondary">View</a>
                    </div>
                @empty
                    <div class="small text-muted">No documents attached.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        @if($admission->enrolledStudent)
            <div class="sms-card border-success mb-3">
                <div class="sms-card-header bg-success-subtle text-success-emphasis">Enrolled Student Record</div>
                <div class="p-3">
                    <p class="mb-2">Permanent Student ID: <code>{{ $admission->enrolledStudent->student_id_number }}</code></p>
                    <p class="mb-3">Admission No: <code>{{ $admission->enrolledStudent->admission_number }}</code></p>
                    <a href="{{ route('students.show', $admission->enrolledStudent) }}" class="btn btn-navy btn-sm">Open Student Profile</a>
                </div>
            </div>
        @elseif($admission->status !== 'rejected')
            <div class="sms-card mb-3">
                <div class="sms-card-header">Step 1: Entrance Assessment / Review</div>
                <div class="p-3">
                    <form action="{{ route('admissions.assess', $admission) }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-md-6"><label class="small fw-medium">Entrance Score (%)</label><input type="number" step="0.1" name="entrance_score" value="{{ $admission->entrance_score }}" class="form-control form-control-sm"></div>
                        <div class="col-md-6">
                            <label class="small fw-medium">Review Stage</label>
                            <select name="status" class="form-select form-select-sm">
                                <option value="under_review" {{ $admission->status === 'under_review' ? 'selected' : '' }}>Under Review</option>
                                <option value="assessed" {{ $admission->status === 'assessed' ? 'selected' : '' }}>Assessed</option>
                            </select>
                        </div>
                        <div class="col-12"><textarea name="entrance_notes" rows="2" class="form-control form-control-sm" placeholder="Assessment remarks...">{{ $admission->entrance_notes }}</textarea></div>
                        <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Save Assessment</button></div>
                    </form>
                </div>
            </div>

            @can('admissions.approve')
            <div class="sms-card mb-3">
                <div class="sms-card-header">Step 2: Approve &amp; Enroll Student</div>
                <div class="p-3">
                    <form action="{{ route('admissions.approve-enroll', $admission) }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-md-6">
                            <label class="small fw-medium">Academic Year</label>
                            <select name="academic_year_id" class="form-select form-select-sm" required>
                                @foreach($academicYears as $yr)<option value="{{ $yr->id }}" {{ $yr->is_current ? 'selected' : '' }}>{{ $yr->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-medium">Term</label>
                            <select name="term_id" class="form-select form-select-sm" required>
                                @foreach($terms as $tm)<option value="{{ $tm->id }}" {{ $tm->is_current ? 'selected' : '' }}>{{ $tm->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-medium">Assigned Class</label>
                            <select name="class_id" class="form-select form-select-sm" required>
                                @foreach($classes as $c)<option value="{{ $c->id }}" {{ $admission->preferred_class_id === $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-medium">Stream / Arm</label>
                            <select name="stream_id" class="form-select form-select-sm">
                                <option value="">None</option>
                                @foreach($streams as $st)<option value="{{ $st->id }}">{{ $st->schoolClass->code }} - {{ $st->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-medium">SHS Programme</label>
                            <select name="programme_id" class="form-select form-select-sm">
                                <option value="">None</option>
                                @foreach($programmes as $p)<option value="{{ $p->id }}" {{ $admission->preferred_programme_id === $p->id ? 'selected' : '' }}>{{ $p->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-medium">House</label>
                            <select name="house_id" class="form-select form-select-sm">
                                <option value="">Assign Later</option>
                                @foreach($houses as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-medium">Boarding Status</label>
                            <select name="boarding_status" class="form-select form-select-sm">
                                <option value="day" {{ $admission->boarding_preference === 'day' ? 'selected' : '' }}>Day</option>
                                <option value="boarding" {{ $admission->boarding_preference === 'boarding' ? 'selected' : '' }}>Boarding</option>
                            </select>
                        </div>
                        <div class="col-md-6"><label class="small fw-medium">Admission Date</label><input type="date" name="admission_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                        <div class="col-12">
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="create_student_account" value="1" id="csa"><label class="form-check-label small" for="csa">Activate Student Portal Account</label></div>
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="create_guardian_account" value="1" id="cga"><label class="form-check-label small" for="cga">Activate Primary Guardian Account</label></div>
                        </div>
                        <div class="col-12"><button class="btn btn-success w-100" data-lock-submit><i class="bi bi-check-circle me-1"></i> Approve, Issue Permanent ID &amp; Enroll</button></div>
                    </form>
                </div>
            </div>

            <div class="sms-card border-danger">
                <div class="sms-card-header text-danger">Reject Application</div>
                <div class="p-3">
                    <form action="{{ route('admissions.reject', $admission) }}" method="POST" data-confirm="Reject this admission application?">
                        @csrf
                        <textarea name="rejection_reason" rows="2" class="form-control form-control-sm mb-2" placeholder="Reason for rejection..." required></textarea>
                        <button class="btn btn-sm btn-outline-danger w-100">Reject Application</button>
                    </form>
                </div>
            </div>
            @endcan
        @endif
    </div>
</div>
@endsection
