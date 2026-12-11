<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ClassStream;
use App\Models\Period;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Subject;
use App\Models\Term;
use App\Models\Timetable;
use App\Models\TimetableEntry;
use App\Services\Academic\TimetableService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

class TimetableController extends Controller
{
    public function __construct(private readonly TimetableService $timetables) {}

    public function index(Request $request): View
    {
        $activeYear = app()->bound('activeAcademicYear') ? app('activeAcademicYear') : AcademicYear::where('is_current', true)->first();
        $activeTerm = app()->bound('activeTerm') ? app('activeTerm') : Term::where('is_current', true)->first();

        $classes = SchoolClass::where('is_active', true)->orderBy('sequence_order')->get();
        $selectedClassId = (int) ($request->input('class_id') ?: $classes->first()?->id);
        $selectedStreamId = $request->input('stream_id') ? (int) $request->input('stream_id') : null;
        $selectedTeacherId = $request->input('teacher_id') ? (int) $request->input('teacher_id') : null;

        $timetable = null;
        if ($activeYear && $activeTerm && $selectedClassId) {
            $timetable = Timetable::with(['entries.subject', 'entries.teacher', 'entries.classroom', 'entries.period'])
                ->where('academic_year_id', $activeYear->id)
                ->where('term_id', $activeTerm->id)
                ->where('class_id', $selectedClassId)
                ->where('stream_id', $selectedStreamId)
                ->first();
        }

        $teacherEntries = collect();
        if ($selectedTeacherId && $activeYear && $activeTerm) {
            $teacherEntries = TimetableEntry::with(['timetable.schoolClass', 'subject', 'classroom', 'period'])
                ->where('teacher_id', $selectedTeacherId)
                ->whereHas('timetable', fn ($q) => $q
                    ->where('academic_year_id', $activeYear->id)
                    ->where('term_id', $activeTerm->id)
                    ->where('status', 'active'))
                ->get();
        }

        return view('academics.timetables.index', [
            'activeYear' => $activeYear,
            'activeTerm' => $activeTerm,
            'classes' => $classes,
            'streams' => ClassStream::where('class_id', $selectedClassId)->get(),
            'selectedClassId' => $selectedClassId,
            'selectedStreamId' => $selectedStreamId,
            'selectedTeacherId' => $selectedTeacherId,
            'timetable' => $timetable,
            'teacherEntries' => $teacherEntries,
            'periods' => Period::where('is_active', true)->orderBy('period_number')->get(),
            'subjects' => Subject::where('is_active', true)->orderBy('name')->get(),
            'teachers' => Staff::where('staff_category', 'teaching')->where('employment_status', 'active')->orderBy('surname')->get(),
            'classrooms' => Classroom::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function storeEntry(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_id' => ['required', 'integer', 'exists:terms,id'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'stream_id' => ['nullable', 'integer', 'exists:class_streams,id'],
            'day_of_week' => ['required', 'integer', 'min:1', 'max:5'],
            'period_id' => ['required', 'integer', 'exists:periods,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['required', 'integer', 'exists:staff,id'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'is_double_period' => ['nullable', 'boolean'],
        ]);

        $cls = SchoolClass::findOrFail($validated['class_id']);
        $timetable = Timetable::firstOrCreate(
            [
                'academic_year_id' => $validated['academic_year_id'],
                'term_id' => $validated['term_id'],
                'class_id' => $validated['class_id'],
                'stream_id' => $validated['stream_id'] ?? null,
            ],
            [
                'title' => "{$cls->name} Timetable",
                'status' => 'active',
                'created_by' => Auth::id(),
            ]
        );

        try {
            $this->timetables->addEntry($timetable, [
                ...$validated,
                'is_double_period' => $request->boolean('is_double_period'),
            ]);
            return back()->with('success', 'Timetable slot scheduled cleanly.');
        } catch (Throwable $e) {
            return back()->withErrors(['timetable' => $e->getMessage()]);
        }
    }

    public function destroyEntry(TimetableEntry $entry): RedirectResponse
    {
        $entry->delete();
        return back()->with('success', 'Timetable slot removed.');
    }
}
