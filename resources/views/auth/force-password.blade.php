@extends('layouts.guest')

@section('title', 'Change Required Password')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card border-0 shadow-lg">
            <div class="card-header text-white py-3" style="background-color: var(--sms-navy-900);">
                <h5 class="mb-0"><i class="bi bi-key-fill me-2"></i>Password Update Required</h5>
            </div>
            <div class="card-body p-4">
                <p class="text-muted small">Your account (<strong>{{ $user->username }}</strong>) requires a personal password update before accessing the system.</p>
                @if($errors->any())
                    <div class="alert alert-danger small py-2">
                        @foreach($errors->all() as $err)
                            <div>{{ $err }}</div>
                        @endforeach
                    </div>
                @endif
                <form action="{{ route('password.force.update') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" name="password" class="form-control" required minlength="8">
                        <div class="form-text">Minimum 8 characters with letters and numbers.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="password_confirmation" class="form-control" required minlength="8">
                    </div>
                    <button type="submit" class="btn btn-navy w-100">Update Password &amp; Continue</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
