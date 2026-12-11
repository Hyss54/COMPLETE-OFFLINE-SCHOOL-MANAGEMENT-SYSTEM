<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AttendanceSession;
use App\Models\ClassTeacherAssignment;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Term;
use App\Services\Academic\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendance) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        $activeYear = app()->bound('activeAcademicYear') ? app('activeAcademicYear') : AcademicYear::where('is_current', true)->first();
        $activeTerm = app()->bound('activeTerm') ? app('activeTerm') : Term::where('is_current', true)->first();

        $classesQuery = SchoolClass::where('is_active', true)->orderBy('sequence_order');
        if (! $user->hasPermission('attendance.correct') && ! $user->hasPermission('academics.manage') && $user->staffProfile && $activeYear) {
            $assignedClassIds = ClassTeacherAssignment::where('staff_id', $user->staffProfile->id)
                ->where('academic_year_id', $activeYear->id)
                ->pluck('class_id');
            if ($assignedClassIds->isNotEmpty()) {
                $classesQuery->whereIn('id', $assignedClassIds);
            }
        }

        $classes = $classesQuery->get();
        $selectedClassId = (int) ($request->input('class_id') ?: $classes->first()?->id);
        $date = $request->input('date', now()->toDateString());

        $students = Student::where('current_class_id', $selectedClassId)
            ->where('status', 'active')
            ->orderBy('surname')
            ->get();

        $session = AttendanceSession::with('entries.corrections')
            ->where('class_id', $selectedClassId)
            ->whereDate('attendance_date', $date)
            ->first();

        $existing = $session ? $session->entries->keyBy('student_id') : collect();

        $reportSummary = null;
        if ($activeYear && $selectedClassId) {
            $reportSummary = $students->map(function (Student $st) use ($activeYear, $activeTerm) {
                return [
                    'student' => $st,
                    'summary' => $this->attendance->studentSummary($st->id, $activeYear->id, $activeTerm?->id),
                ];
            });
        }

        return view('academics.attendance.index', compact(
            'classes', 'selectedClassId', 'date', 'students', 'session', 'existing', 'activeYear', 'activeTerm', 'reportSummary'
        ));
    }

    public function mark(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_id' => ['required', 'integer', 'exists:terms,id'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'attendance_date' => ['required', 'date'],
            'statuses' => ['required', 'array'],
            'statuses.*' => ['required', 'in:present,absent,late,excused,sick_leave'],
            'remarks' => ['nullable', 'array'],
        ]);

        $this->attendance->markClassAttendance(
            [
                'academic_year_id' => $validated['academic_year_id'],
                'term_id' => $validated['term_id'],
                'class_id' => $validated['class_id'],
                'attendance_date' => $validated['attendance_date'],
            ],
            $validated['statuses'],
            $validated['remarks'] ?? []
        );

        return back()->with('success', 'Daily class attendance saved.');
    }

    public function correct(Request $request, StudentAttendance $record): RedirectResponse
    {
        $validated = $request->validate([
            'new_status' => ['required', 'in:present,absent,late,excused,sick_leave'],
            'reason' => ['required', 'string', 'max:300'],
        ]);

        $this->attendance->correctAttendance($record, $validated['new_status'], $validated['reason']);

        return back()->with('success', 'Attendance record corrected with audit log.');
    }

    public function staffIndex(Request $request): View
    {
        $date = $request->input('date', now()->toDateString());
        $staffList = Staff::where('employment_status', 'active')->orderBy('surname')->get();
        $existing = StaffAttendance::whereDate('attendance_date', $date)->get()->keyBy('staff_id');

        return view('academics.attendance.staff', compact('date', 'staffList', 'existing'));
    }

    public function staffMark(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'attendance_date' => ['required', 'date'],
            'statuses' => ['required', 'array'],
            'statuses.*' => ['required', 'in:present,absent,late,on_leave,official_duty'],
        ]);

        foreach ($validated['statuses'] as $staffId => $status) {
            StaffAttendance::updateOrCreate(
                ['staff_id' => $staffId, 'attendance_date' => $validated['attendance_date']],
                ['status' => $status, 'recorded_by' => Auth::id()]
            );
        }

        return back()->with('success', 'Staff attendance recorded.');
    }
}
