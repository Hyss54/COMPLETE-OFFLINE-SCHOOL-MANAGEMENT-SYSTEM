@extends('layouts.guest')

@section('title', 'Sign In')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card border-0 shadow-lg rounded-3 overflow-hidden">
            <div class="card-header text-white text-center py-4" style="background-color: var(--sms-navy-900);">
                @if(!empty($school?->logo_path) && file_exists(public_path($school->logo_path)))
                    <img src="{{ asset($school->logo_path) }}" alt="School Logo" class="rounded bg-white p-1 mb-2" style="width:64px;height:64px;object-fit:contain;">
                @else
                    <div class="mx-auto mb-2 rounded-circle bg-white d-flex align-items-center justify-content-center" style="width:56px;height:56px;color:var(--sms-navy-900);">
                        <i class="bi bi-mortarboard-fill fs-2"></i>
                    </div>
                @endif
                <h4 class="mb-0 fw-bold">{{ $school->name ?? 'School Management System' }}</h4>
                <small class="text-white-50">{{ $school->motto ?? 'Offline LAN Institutional Portal' }}</small>
            </div>
            <div class="card-body p-4 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0 fw-semibold text-dark">Staff &amp; Portal Sign In</h5>
                    <span id="lan-server-status" class="sms-status-pill {{ ($health['database'] ?? '') === 'connected' ? 'online' : 'offline' }}">
                        <i class="bi bi-hdd-network-fill"></i>
                        {{ ($health['database'] ?? '') === 'connected' ? 'Server & DB Online' : 'DB Offline' }}
                    </span>
                </div>

                @if(session('status'))
                    <div class="alert alert-info py-2 small">{{ session('status') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger py-2 small">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form action="{{ route('login.submit') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="username" class="form-label fw-medium">Username or Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" class="form-control" id="username" name="username" value="{{ old('username') }}" required autofocus placeholder="e.g. superadmin">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label fw-medium">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember">
                            <label class="form-check-label small text-muted" for="remember">Keep session on this workstation</label>
                        </div>
                        <small class="text-muted">Forgot password? Contact Admin</small>
                    </div>
                    <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold" data-lock-submit>
                        <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Local Server
                    </button>
                </form>
            </div>
            <div class="card-footer bg-light text-center py-2 small text-muted">
                Host: <code>{{ $health['server_host'] ?? request()->getHttpHost() }}</code> &middot; Offline Mode Active
            </div>
        </div>
    </div>
</div>
@endsection
