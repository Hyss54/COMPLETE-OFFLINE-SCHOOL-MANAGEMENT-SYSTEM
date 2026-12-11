@extends('layouts.app')

@section('title', 'Staff Attendance')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0" style="color:var(--sms-navy-900);">Teaching &amp; Non-Teaching Staff Attendance</h4>
    <a href="{{ route('academics.attendance.index') }}" class="btn btn-sm btn-outline-secondary">Student Attendance</a>
</div>
<div class="sms-card">
    <div class="sms-card-header">Date: {{ $date }}</div>
    <form action="{{ route('academics.attendance.staff.mark') }}" method="POST">
        @csrf
        <input type="hidden" name="attendance_date" value="{{ $date }}">
        <table class="table table-sm mb-0">
            <thead><tr><th>Staff ID</th><th>Name</th><th>Category</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($staffList as $st)
                @php $rec = $existing[$st->id] ?? null; @endphp
                <tr>
                    <td><code>{{ $st->staff_id_number }}</code></td>
                    <td class="fw-semibold">{{ $st->full_name }}</td>
                    <td>{{ ucfirst(str_replace('_',' ',$st->staff_category)) }}</td>
                    <td>
                        <select name="statuses[{{ $st->id }}]" class="form-select form-select-sm" style="width:180px;">
                            @foreach(['present','absent','late','on_leave','official_duty'] as $s)
                                <option value="{{ $s }}" {{ ($rec?->status ?? 'present') === $s ? 'selected' : '' }}>{{ ucwords(str_replace('_',' ',$s)) }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-3">No staff records registered yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        @if($staffList->isNotEmpty())
            <div class="p-3 border-top"><button class="btn btn-navy btn-sm">Save Staff Attendance</button></div>
        @endif
    </form>
</div>
@endsection
