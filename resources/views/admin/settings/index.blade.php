@extends('layouts.app')

@section('title', 'School Settings')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">Institutional &amp; Offline System Settings</h4>
        <div class="text-muted small">Configure school branding, NaCCA/International curriculum mode, campuses, security policies, and backup targets.</div>
    </div>
</div>

<div class="row g-3">
    <!-- School Profile -->
    <div class="col-lg-7">
        <div class="sms-card mb-3">
            <div class="sms-card-header"><i class="bi bi-building-gear me-2"></i>Institution Profile &amp; Branding</div>
            <div class="p-3">
                <form action="{{ route('admin.settings.school') }}" method="POST" enctype="multipart/form-data" class="row g-3">
                    @csrf
                    <div class="col-md-8">
                        <label class="form-label">School Name *</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $school->name) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Short Name / Acronym</label>
                        <input type="text" name="short_name" class="form-control" value="{{ old('short_name', $school->short_name) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">School Motto</label>
                        <input type="text" name="motto" class="form-control" value="{{ old('motto', $school->motto) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Curriculum Framework</label>
                        <select name="curriculum_type" class="form-select">
                            <option value="ghana_nacca" {{ $school->curriculum_type === 'ghana_nacca' ? 'selected' : '' }}>Ghanaian NaCCA / BECE / WASSCE</option>
                            <option value="international" {{ $school->curriculum_type === 'international' ? 'selected' : '' }}>International Curriculum</option>
                            <option value="hybrid" {{ $school->curriculum_type === 'hybrid' ? 'selected' : '' }}>Hybrid (NaCCA + International)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">GES / Reg. Code</label>
                        <input type="text" name="registration_code" class="form-control" value="{{ old('registration_code', $school->registration_code) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Currency Code</label>
                        <input type="text" name="currency_code" class="form-control" value="{{ old('currency_code', $school->currency_code) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Currency Symbol</label>
                        <input type="text" name="currency_symbol" class="form-control" value="{{ old('currency_symbol', $school->currency_symbol) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Official Email</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', $school->email) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Official Phone</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $school->phone) }}">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Postal / Street Address</label>
                        <input type="text" name="address" class="form-control" value="{{ old('address', $school->address) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">GhanaPost GPS</label>
                        <input type="text" name="digital_gps_address" class="form-control" value="{{ old('digital_gps_address', $school->digital_gps_address) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">School Logo (Local Upload)</label>
                        <input type="file" name="logo" class="form-control" accept="image/png,image/jpeg,image/webp">
                    </div>
                    <div class="col-md-6 d-flex align-items-end gap-4 pb-1">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="boarding_enabled" value="1" id="boardingEnabled" {{ $school->boarding_enabled ? 'checked' : '' }}>
                            <label class="form-check-label" for="boardingEnabled">Enable Boarding</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="transport_enabled" value="1" id="transportEnabled" {{ $school->transport_enabled ? 'checked' : '' }}>
                            <label class="form-check-label" for="transportEnabled">Enable Transport</label>
                        </div>
                    </div>
                    @can('settings.update')
                        <div class="col-12">
                            <button type="submit" class="btn btn-navy">Save School Profile</button>
                        </div>
                    @endcan
                </form>
            </div>
        </div>

        <!-- Campuses -->
        <div class="sms-card">
            <div class="sms-card-header"><i class="bi bi-geo-alt me-2"></i>Campuses</div>
            <div class="p-3">
                <ul class="list-group list-group-flush mb-3">
                    @foreach($school->campuses as $campus)
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div>
                                <strong>{{ $campus->name }}</strong> <code class="ms-1">{{ $campus->code }}</code>
                                <div class="small text-muted">{{ $campus->address }}</div>
                            </div>
                            <span class="badge {{ $campus->is_main ? 'bg-primary' : 'bg-secondary' }}">{{ $campus->is_main ? 'Main' : 'Branch' }}</span>
                        </li>
                    @endforeach
                </ul>
                @can('settings.update')
                    <form action="{{ route('admin.settings.campuses.store') }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-md-5"><input type="text" name="name" class="form-control form-control-sm" placeholder="Campus Name" required></div>
                        <div class="col-md-3"><input type="text" name="code" class="form-control form-control-sm" placeholder="Code" required></div>
                        <div class="col-md-4"><button type="submit" class="btn btn-sm btn-outline-primary w-100">Add Campus</button></div>
                    </form>
                @endcan
            </div>
        </div>
    </div>

    <!-- System Parameters & LAN Diagnostics -->
    <div class="col-lg-5">
        <div class="sms-card mb-3">
            <div class="sms-card-header"><i class="bi bi-shield-check me-2"></i>Security, Identifiers &amp; Backup Paths</div>
            <div class="p-3">
                <form action="{{ route('admin.settings.system') }}" method="POST">
                    @csrf
                    @foreach($systemSettings as $group => $items)
                        <div class="fw-bold text-uppercase small text-primary mt-2 mb-2">{{ $group }}</div>
                        @foreach($items as $setting)
                            <div class="mb-2">
                                <label class="form-label small mb-1 fw-medium">{{ $setting->setting_key }}</label>
                                <input type="text" name="settings[{{ $setting->setting_key }}]" value="{{ $setting->setting_value }}" class="form-control form-control-sm">
                                <div class="form-text" style="font-size:0.73rem;">{{ $setting->description }}</div>
                            </div>
                        @endforeach
                    @endforeach
                    @can('settings.update')
                        <button type="submit" class="btn btn-navy mt-2 w-100">Save System Parameters</button>
                    @endcan
                </form>
            </div>
        </div>

        <div class="sms-card">
            <div class="sms-card-header"><i class="bi bi-cpu me-2"></i>Server &amp; Database Status</div>
            <div class="p-3 small">
                <div class="d-flex justify-content-between py-1 border-bottom"><span>Database</span><strong class="text-success">{{ strtoupper($serverHealth['database']) }}</strong></div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span>Schema</span><code>{{ $serverHealth['database_name'] }}</code></div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span>DB Version</span><span>{{ $serverHealth['database_version'] }}</span></div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span>PHP Version</span><span>{{ $serverHealth['php_version'] }}</span></div>
                <div class="d-flex justify-content-between py-1"><span>Free Disk</span><span>{{ $serverHealth['disk_free_gb'] }} GB / {{ $serverHealth['disk_total_gb'] }} GB</span></div>
            </div>
        </div>
    </div>
</div>
@endsection
