@extends('layouts.app')

@section('title', $student->full_name . ' — Student Profile')

@section('content')
<div class="sms-card p-3 mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-3">
            @if($student->photo_path)
                <img src="{{ route('students.photo', $student) }}" alt="Photo" class="rounded border" style="width:74px;height:74px;object-fit:cover;">
            @else
                <div class="rounded border bg-light d-flex align-items-center justify-content-center" style="width:74px;height:74px;">
                    <i class="bi bi-person fs-1 text-secondary"></i>
                </div>
            @endif
            <div>
                <h4 class="fw-bold mb-1" style="color:var(--sms-navy-900);">{{ $student->full_name }}</h4>
                <div class="small">
                    Permanent ID: <code class="fw-bold">{{ $student->student_id_number }}</code>
                    &middot; Admission No: <code>{{ $student->admission_number }}</code>
                    &middot; <span class="badge {{ $student->status === 'active' ? 'bg-success' : 'bg-danger' }}">{{ strtoupper($student->status) }}</span>
                </div>
                <div class="small text-muted mt-1">
                    {{ $student->currentLevel->name }} &mdash; <strong>{{ $student->currentClass->name }}</strong>
                    @if($student->currentStream) ({{ $student->currentStream->name }}) @endif
                    @if($student->currentProgramme) &middot; {{ $student->currentProgramme->name }} @endif
                    &middot; {{ ucfirst($student->boarding_status) }}
                </div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="border rounded p-1 bg-white text-center">{!! $qrSvg !!}</div>
            <div class="d-flex flex-column gap-1">
                <a href="{{ route('students.id-card', $student) }}" class="btn btn-sm btn-navy"><i class="bi bi-person-vcard me-1"></i> View ID Card</a>
                <a href="{{ route('students.id-card-pdf', $student) }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-earmark-pdf me-1"></i> Download ID PDF</a>
            </div>
        </div>
    </div>
</div>

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabBiodata" type="button">Biodata</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabGuardians" type="button">Guardians &amp; Emergency</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabHistory" type="button">Class History</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabDocs" type="button">Documents</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabLifecycle" type="button">Transfers, Withdrawals &amp; Awards</button></li>
</ul>

<div class="tab-content">
    <!-- Biodata Tab -->
    <div class="tab-pane fade show active" id="tabBiodata">
        <div class="sms-card p-3">
            @can('students.manage')
            <form action="{{ route('students.update', $student) }}" method="POST" enctype="multipart/form-data" class="row g-3">
                @csrf @method('PUT')
                <div class="col-md-4"><label class="form-label">First Name</label><input type="text" name="first_name" value="{{ $student->first_name }}" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label">Middle Name</label><input type="text" name="middle_name" value="{{ $student->middle_name }}" class="form-control"></div>
                <div class="col-md-4"><label class="form-label">Surname</label><input type="text" name="surname" value="{{ $student->surname }}" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label">Gender</label><select name="gender" class="form-select"><option value="male" {{ $student->gender === 'male' ? 'selected' : '' }}>Male</option><option value="female" {{ $student->gender === 'female' ? 'selected' : '' }}>Female</option></select></div>
                <div class="col-md-3"><label class="form-label">Date of Birth</label><input type="date" name="date_of_birth" value="{{ $student->date_of_birth->toDateString() }}" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label">Nationality</label><input type="text" name="nationality" value="{{ $student->nationality }}" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label">Religion</label><input type="text" name="religion" value="{{ $student->religion }}" class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Residential Address</label><input type="text" name="residential_address" value="{{ $student->residential_address }}" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label">GPS Address</label><input type="text" name="gps_address" value="{{ $student->gps_address }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Update Photo</label><input type="file" name="photo" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Class</label><select name="current_class_id" class="form-select">@foreach($classes as $c)<option value="{{ $c->id }}" {{ $student->current_class_id === $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
                <div class="col-md-3"><label class="form-label">Stream</label><select name="current_stream_id" class="form-select"><option value="">None</option>@foreach($streams as $s)<option value="{{ $s->id }}" {{ $student->current_stream_id === $s->id ? 'selected' : '' }}>{{ $s->schoolClass->code }} - {{ $s->name }}</option>@endforeach</select></div>
                <div class="col-md-3"><label class="form-label">House</label><select name="house_id" class="form-select"><option value="">None</option>@foreach($houses as $h)<option value="{{ $h->id }}" {{ $student->house_id === $h->id ? 'selected' : '' }}>{{ $h->name }}</option>@endforeach</select></div>
                <div class="col-md-3"><label class="form-label">Boarding</label><select name="boarding_status" class="form-select"><option value="day" {{ $student->boarding_status === 'day' ? 'selected' : '' }}>Day</option><option value="boarding" {{ $student->boarding_status === 'boarding' ? 'selected' : '' }}>Boarding</option></select></div>
                <div class="col-12"><button class="btn btn-navy">Save Biodata Changes</button></div>
            </form>
            @else
                <dl class="row mb-0 small">
                    <dt class="col-sm-3 text-muted">Date of Birth</dt><dd class="col-sm-9">{{ $student->date_of_birth->format('d M Y') }}</dd>
                    <dt class="col-sm-3 text-muted">Nationality</dt><dd class="col-sm-9">{{ $student->nationality }}</dd>
                    <dt class="col-sm-3 text-muted">Address</dt><dd class="col-sm-9">{{ $student->residential_address }} {{ $student->gps_address ? "({$student->gps_address})" : '' }}</dd>
                    <dt class="col-sm-3 text-muted">Admission Date</dt><dd class="col-sm-9">{{ $student->admission_date->format('d M Y') }}</dd>
                </dl>
            @endcan
        </div>
    </div>

    <!-- Guardians Tab -->
    <div class="tab-pane fade" id="tabGuardians">
        <div class="row g-3">
            <div class="col-lg-7">
                <div class="sms-card mb-3">
                    <div class="sms-card-header">Linked Parents / Guardians</div>
                    <div class="p-3">
                        @forelse($student->guardians as $g)
                            <div class="border rounded p-2 mb-2 small">
                                <strong>{{ $g->full_name }}</strong> ({{ $g->pivot->relationship }})
                                @if($g->pivot->is_primary)<span class="badge bg-primary ms-1">Primary</span>@endif
                                @if($g->pivot->is_authorized_pickup)<span class="badge bg-success ms-1">Authorized Pickup</span>@endif
                                <div>Phone: {{ $g->phone_primary }} {{ $g->email ? "· {$g->email}" : '' }}</div>
                            </div>
                        @empty
                            <div class="small text-muted">No guardians linked yet.</div>
                        @endforelse
                    </div>
                </div>
                <div class="sms-card">
                    <div class="sms-card-header">Additional Emergency Contacts</div>
                    <div class="p-3">
                        @forelse($student->emergencyContacts as $ec)
                            <div class="border-bottom py-2 small"><strong>{{ $ec->contact_name }}</strong> ({{ $ec->relationship }}) — {{ $ec->phone }}</div>
                        @empty
                            <div class="small text-muted">No additional emergency contacts.</div>
                        @endforelse
                    </div>
                </div>
            </div>
            @can('students.manage')
            <div class="col-lg-5">
                <div class="sms-card mb-3">
                    <div class="sms-card-header">Add / Link Guardian</div>
                    <div class="p-3">
                        <form action="{{ route('students.guardians.store', $student) }}" method="POST" class="row g-2">
                            @csrf
                            <div class="col-7"><input type="text" name="full_name" class="form-control form-control-sm" placeholder="Full Name" required></div>
                            <div class="col-5"><input type="text" name="relationship" class="form-control form-control-sm" placeholder="Relationship" required></div>
                            <div class="col-6"><input type="text" name="phone_primary" class="form-control form-control-sm" placeholder="Primary Phone" required></div>
                            <div class="col-6"><input type="email" name="email" class="form-control form-control-sm" placeholder="Email"></div>
                            <div class="col-12 form-check ms-2"><input type="checkbox" name="is_authorized_pickup" value="1" class="form-check-input" checked id="authPick"><label class="form-check-label small" for="authPick">Authorized Collection Person</label></div>
                            <div class="col-12"><button class="btn btn-sm btn-navy w-100">Link Guardian</button></div>
                        </form>
                    </div>
                </div>
                <div class="sms-card">
                    <div class="sms-card-header">Add Emergency Contact</div>
                    <div class="p-3">
                        <form action="{{ route('students.emergency-contacts.store', $student) }}" method="POST" class="row g-2">
                            @csrf
                            <div class="col-7"><input type="text" name="contact_name" class="form-control form-control-sm" placeholder="Contact Name" required></div>
                            <div class="col-5"><input type="text" name="relationship" class="form-control form-control-sm" placeholder="Relation" required></div>
                            <div class="col-8"><input type="text" name="phone" class="form-control form-control-sm" placeholder="Phone Number" required></div>
                            <div class="col-4"><input type="number" name="priority" class="form-control form-control-sm" value="1" min="1" max="5"></div>
                            <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Add Emergency Contact</button></div>
                        </form>
                    </div>
                </div>
            </div>
            @endcan
        </div>
    </div>

    <!-- Class History Tab -->
    <div class="tab-pane fade" id="tabHistory">
        <div class="sms-card">
            <div class="sms-card-header">Permanent Academic &amp; Class History</div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Academic Year</th><th>Class</th><th>Start Date</th><th>End Date</th><th>Outcome</th><th>Remarks</th></tr></thead>
                <tbody>
                @foreach($student->classHistory as $hist)
                    <tr>
                        <td>{{ $hist->academicYear->name }}</td>
                        <td class="fw-semibold">{{ $hist->schoolClass->name }}</td>
                        <td class="small">{{ $hist->start_date->format('d M Y') }}</td>
                        <td class="small">{{ $hist->end_date?->format('d M Y') ?? 'Present' }}</td>
                        <td><span class="badge bg-light text-dark border">{{ strtoupper($hist->outcome) }}</span></td>
                        <td class="small text-muted">{{ $hist->remarks }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Documents Tab -->
    <div class="tab-pane fade" id="tabDocs">
        <div class="row g-3">
            <div class="col-lg-7">
                <div class="sms-card">
                    <div class="sms-card-header">Private Student Documents</div>
                    <div class="p-3">
                        @forelse($student->documents as $doc)
                            <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                                <span><strong>{{ $doc->document_type }}:</strong> {{ $doc->title }}</span>
                                <a href="{{ route('students.documents.download', $doc) }}" target="_blank" class="btn btn-sm btn-outline-primary">Open</a>
                            </div>
                        @empty
                            <div class="small text-muted">No documents uploaded yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>
            @can('students.manage')
            <div class="col-lg-5">
                <div class="sms-card">
                    <div class="sms-card-header">Upload Document</div>
                    <div class="p-3">
                        <form action="{{ route('students.documents.store', $student) }}" method="POST" enctype="multipart/form-data" class="row g-2">
                            @csrf
                            <div class="col-12"><input type="text" name="document_type" class="form-control form-control-sm" placeholder="Document Type (e.g. Birth Cert)" required></div>
                            <div class="col-12"><input type="text" name="title" class="form-control form-control-sm" placeholder="Title" required></div>
                            <div class="col-12"><input type="file" name="document" class="form-control form-control-sm" required></div>
                            <div class="col-12"><button class="btn btn-sm btn-navy w-100">Upload Privately</button></div>
                        </form>
                    </div>
                </div>
            </div>
            @endcan
        </div>
    </div>

    <!-- Transfers, Withdrawals & Awards Tab -->
    <div class="tab-pane fade" id="tabLifecycle">
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="sms-card mb-3">
                    <div class="sms-card-header">Transfers</div>
                    <div class="p-3">
                        @foreach($student->transfers as $tr)
                            <div class="border-bottom py-2 small">
                                <strong>{{ strtoupper(str_replace('_',' ',$tr->transfer_type)) }}</strong> ({{ $tr->transfer_date->format('d M Y') }})
                                <div class="text-muted">{{ $tr->reason }}</div>
                            </div>
                        @endforeach
                        @can('students.manage')
                        <form action="{{ route('students.transfers.store', $student) }}" method="POST" class="row g-2 mt-2">
                            @csrf
                            <div class="col-6"><select name="transfer_type" class="form-select form-select-sm"><option value="internal_class">Internal Class Transfer</option><option value="external_out">External Transfer Out</option></select></div>
                            <div class="col-6"><input type="date" name="transfer_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                            <div class="col-6"><select name="to_class_id" class="form-select form-select-sm"><option value="">Target Class (Internal)</option>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                            <div class="col-6"><input type="text" name="external_school_name" class="form-control form-control-sm" placeholder="Destination School (External)"></div>
                            <div class="col-12"><input type="text" name="reason" class="form-control form-control-sm" placeholder="Transfer Reason" required></div>
                            <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Record Transfer</button></div>
                        </form>
                        @endcan
                    </div>
                </div>

                <div class="sms-card">
                    <div class="sms-card-header">Awards &amp; Achievements</div>
                    <div class="p-3">
                        @foreach($student->awards as $aw)
                            <div class="border-bottom py-2 small"><strong>{{ $aw->title }}</strong> ({{ $aw->category }}) — {{ $aw->awarded_date->format('d M Y') }}</div>
                        @endforeach
                        @can('students.manage')
                        <form action="{{ route('students.awards.store', $student) }}" method="POST" class="row g-2 mt-2">
                            @csrf
                            <div class="col-6"><select name="academic_year_id" class="form-select form-select-sm">@foreach($academicYears as $yr)<option value="{{ $yr->id }}" {{ $yr->is_current ? 'selected' : '' }}>{{ $yr->name }}</option>@endforeach</select></div>
                            <div class="col-6"><input type="date" name="awarded_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                            <div class="col-7"><input type="text" name="title" class="form-control form-control-sm" placeholder="Award Title" required></div>
                            <div class="col-5"><input type="text" name="category" class="form-control form-control-sm" placeholder="Academic/Sports" required></div>
                            <div class="col-12"><button class="btn btn-sm btn-outline-success w-100">Record Award</button></div>
                        </form>
                        @endcan
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="sms-card">
                    <div class="sms-card-header">Student Withdrawal &amp; Clearance</div>
                    <div class="p-3">
                        @foreach($student->withdrawals as $wd)
                            <div class="border rounded p-2 mb-2 small">
                                <strong>Status: {{ strtoupper($wd->status) }}</strong> &middot; Date: {{ $wd->withdrawal_date->format('d M Y') }}
                                <div class="text-muted mb-2">{{ $wd->reason }}</div>
                                @if($wd->status === 'pending')
                                    @can('students.manage')
                                    <form action="{{ route('students.withdrawals.approve', $wd) }}" method="POST">
                                        @csrf
                                        <div class="form-check"><input class="form-check-input" type="checkbox" name="academic_cleared" value="1" id="ac{{ $wd->id }}"><label class="form-check-label" for="ac{{ $wd->id }}">Academic &amp; Library Cleared</label></div>
                                        <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="finance_cleared" value="1" id="fc{{ $wd->id }}"><label class="form-check-label" for="fc{{ $wd->id }}">Financial Fees Cleared</label></div>
                                        <button class="btn btn-sm btn-danger">Approve Withdrawal</button>
                                    </form>
                                    @endcan
                                @endif
                            </div>
                        @endforeach
                        @can('students.manage')
                        <form action="{{ route('students.withdrawals.store', $student) }}" method="POST" class="row g-2 mt-2">
                            @csrf
                            <div class="col-5"><input type="date" name="withdrawal_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                            <div class="col-7"><input type="text" name="reason" class="form-control form-control-sm" placeholder="Withdrawal Reason" required></div>
                            <div class="col-12"><button class="btn btn-sm btn-outline-danger w-100">Initiate Withdrawal Request</button></div>
                        </form>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
