<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\MessageRecipient;
use App\Models\SchoolEvent;
use App\Models\Term;
use App\Models\User;
use App\Services\Communication\CommunicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CommunicationController extends Controller
{
    public function __construct(private readonly CommunicationService $comms) {}

    public function index(Request $request): View
    {
        $tab = $request->input('tab', 'announcements');
        $user = Auth::user();
        $activeYear = app()->bound('activeAcademicYear') ? app('activeAcademicYear') : AcademicYear::where('is_current', true)->first();
        $activeTerm = app()->bound('activeTerm') ? app('activeTerm') : Term::where('is_current', true)->first();

        $announcements = Announcement::with('author')
            ->where(function ($q) use ($user) {
                if ($user->hasPermission('communications.manage')) {
                    return;
                }
                $q->where('audience_type', 'all')
                    ->orWhereHas('recipients', fn ($rq) => $rq->where('users.id', $user->id));
            })
            ->latest('published_at')
            ->paginate(15)
            ->withQueryString();

        $inbox = MessageRecipient::with('message.sender')
            ->where('recipient_id', $user->id)
            ->latest()
            ->limit(30)
            ->get();

        $events = SchoolEvent::orderBy('event_date')->limit(30)->get();

        return view('communication.index', [
            'tab' => $tab,
            'announcements' => $announcements,
            'inbox' => $inbox,
            'events' => $events,
            'users' => User::where('is_active', true)->where('id', '!=', $user->id)->orderBy('full_name')->get(),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'activeYear' => $activeYear,
            'activeTerm' => $activeTerm,
        ]);
    }

    public function storeAnnouncement(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string'],
            'audience_type' => ['required', 'in:all,staff,teachers,parents,students,level,department'],
            'target_ref_id' => ['nullable', 'integer'],
            'priority' => ['required', 'in:normal,important,urgent'],
        ]);

        $this->comms->publishAnnouncement($validated);
        return back()->with('success', 'Announcement published internally.');
    }

    public function sendMessage(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'recipient_ids' => ['required', 'array', 'min:1'],
            'recipient_ids.*' => ['integer', 'exists:users,id'],
            'subject' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string'],
        ]);

        $this->comms->sendInternalMessage($validated['recipient_ids'], $validated['subject'], $validated['body']);
        return redirect()->route('communications.index', ['tab' => 'messages'])->with('success', 'Internal message delivered.');
    }

    public function markMessageRead(MessageRecipient $recipient): RedirectResponse
    {
        abort_unless($recipient->recipient_id === Auth::id(), 403);
        $recipient->update(['is_read' => true, 'read_at' => now()]);
        return back();
    }

    public function storeEvent(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_id' => ['nullable', 'integer', 'exists:terms,id'],
            'title' => ['required', 'string', 'max:180'],
            'event_date' => ['required', 'date'],
            'venue' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
        ]);

        SchoolEvent::create([...$validated, 'created_by' => Auth::id()]);
        return redirect()->route('communications.index', ['tab' => 'events'])->with('success', 'School event scheduled.');
    }
}
