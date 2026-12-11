@extends('layouts.app')

@section('title', 'Offline Communication Center')

@section('content')
<h4 class="fw-bold mb-3" style="color:var(--sms-navy-900);">Internal Offline Communication &amp; Notices</h4>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link {{ $tab === 'announcements' ? 'active fw-semibold' : '' }}" href="{{ route('communications.index', ['tab' => 'announcements']) }}">Announcements &amp; Notices</a></li>
    <li class="nav-item"><a class="nav-link {{ $tab === 'messages' ? 'active fw-semibold' : '' }}" href="{{ route('communications.index', ['tab' => 'messages']) }}">Internal Messages</a></li>
    <li class="nav-item"><a class="nav-link {{ $tab === 'events' ? 'active fw-semibold' : '' }}" href="{{ route('communications.index', ['tab' => 'events']) }}">School Events</a></li>
</ul>

@if($tab === 'announcements')
<div class="row g-3">
    <div class="col-lg-{{ auth()->user()->can('communications.manage') ? '7' : '12' }}">
        <div class="sms-card">
            <div class="sms-card-header">Institutional &amp; Departmental Notices</div>
            <div class="p-3">
                @forelse($announcements as $ann)
                    <div class="border rounded p-3 mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <h6 class="fw-bold mb-0">{{ $ann->title }}</h6>
                            <span class="badge {{ $ann->priority === 'urgent' ? 'bg-danger' : ($ann->priority === 'important' ? 'bg-warning text-dark' : 'bg-primary') }}">
                                {{ strtoupper($ann->priority) }} &middot; {{ strtoupper($ann->audience_type) }}
                            </span>
                        </div>
                        <p class="small mb-1">{{ $ann->body }}</p>
                        <small class="text-muted">By {{ $ann->author->full_name }} &middot; {{ $ann->published_at?->format('d M Y H:i') }}</small>
                    </div>
                @empty
                    <div class="text-muted small">No announcements posted yet.</div>
                @endforelse
            </div>
        </div>
    </div>
    @can('communications.manage')
    <div class="col-lg-5">
        <div class="sms-card">
            <div class="sms-card-header">Publish Offline Notice</div>
            <div class="p-3">
                <form action="{{ route('communications.announcements.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12"><input type="text" name="title" class="form-control form-control-sm" placeholder="Announcement Title *" required></div>
                    <div class="col-6">
                        <select name="audience_type" class="form-select form-select-sm">
                            <option value="all">All School Users</option>
                            <option value="staff">All Staff</option>
                            <option value="teachers">Teachers Only</option>
                            <option value="parents">Parents Only</option>
                            <option value="students">Students Only</option>
                            <option value="department">Specific Department</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <select name="priority" class="form-select form-select-sm">
                            <option value="normal">Normal</option>
                            <option value="important">Important</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <select name="target_ref_id" class="form-select form-select-sm">
                            <option value="">Target Department (if selected above)</option>
                            @foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-12"><textarea name="body" rows="4" class="form-control form-control-sm" placeholder="Notice message..." required></textarea></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Publish Announcement</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>

@elseif($tab === 'messages')
<div class="row g-3">
    <div class="col-lg-7">
        <div class="sms-card">
            <div class="sms-card-header">My Internal Inbox</div>
            <div class="p-3">
                @forelse($inbox as $rec)
                    <div class="border rounded p-2 mb-2 small {{ $rec->is_read ? 'bg-light' : 'border-primary' }}">
                        <div class="d-flex justify-content-between">
                            <strong>{{ $rec->message->subject }}</strong>
                            @if(!$rec->is_read)
                                <form action="{{ route('communications.messages.read', $rec) }}" method="POST">@csrf <button class="btn btn-xs btn-outline-primary py-0 px-2 small">Mark Read</button></form>
                            @endif
                        </div>
                        <div class="text-muted">From: {{ $rec->message->sender->full_name }} &middot; {{ $rec->message->sent_at->format('d M Y H:i') }}</div>
                        <p class="mb-0 mt-1">{{ $rec->message->body }}</p>
                    </div>
                @empty
                    <div class="text-muted small">No internal messages received yet.</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="sms-card">
            <div class="sms-card-header">Send Internal LAN Message</div>
            <div class="p-3">
                <form action="{{ route('communications.messages.send') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12">
                        <label class="small">Recipients</label>
                        <select name="recipient_ids[]" class="form-select form-select-sm" multiple size="5" required>
                            @foreach($users as $u)<option value="{{ $u->id }}">{{ $u->full_name }} ({{ $u->username }})</option>@endforeach
                        </select>
                    </div>
                    <div class="col-12"><input type="text" name="subject" class="form-control form-control-sm" placeholder="Subject *" required></div>
                    <div class="col-12"><textarea name="body" rows="3" class="form-control form-control-sm" placeholder="Message..." required></textarea></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Send Message</button></div>
                </form>
            </div>
        </div>
    </div>
</div>

@elseif($tab === 'events')
<div class="row g-3">
    <div class="col-lg-7">
        <div class="sms-card">
            <div class="sms-card-header">Upcoming School Events</div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Date</th><th>Event</th><th>Venue</th></tr></thead>
                <tbody>
                @forelse($events as $ev)
                    <tr><td class="small">{{ $ev->event_date->format('d M Y') }}</td><td class="fw-semibold">{{ $ev->title }}</td><td class="small">{{ $ev->venue ?? '—' }}</td></tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-3">No events scheduled yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @can('communications.manage')
    <div class="col-lg-5">
        <div class="sms-card">
            <div class="sms-card-header">Schedule School Event</div>
            <div class="p-3">
                <form action="{{ route('communications.events.store') }}" method="POST" class="row g-2">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                    <input type="hidden" name="term_id" value="{{ $activeTerm?->id }}">
                    <div class="col-12"><input type="text" name="title" class="form-control form-control-sm" placeholder="Event Title *" required></div>
                    <div class="col-6"><input type="date" name="event_date" class="form-control form-control-sm" required></div>
                    <div class="col-6"><input type="text" name="venue" class="form-control form-control-sm" placeholder="Venue"></div>
                    <div class="col-12"><textarea name="description" rows="2" class="form-control form-control-sm" placeholder="Description"></textarea></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Save Event</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>
@endif
@endsection
