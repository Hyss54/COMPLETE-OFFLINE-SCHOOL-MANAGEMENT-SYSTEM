<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\ClassStream;
use App\Models\ClassSubject;
use App\Models\ClassTeacherAssignment;
use App\Models\LessonPlan;
use App\Models\Programme;
use App\Models\SchemeOfWork;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Subject;
use App\Models\SyllabusCoverage;
use App\Models\TeacherSubjectAssignment;
use App\Models\Term;
use App\Services\Security\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AcademicOperationsController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request): View
    {
        $tab = $request->input('tab', 'allocations');
        $user = Auth::user();
        $staff = $user->staffProfile;
        $activeYear = app()->bound('activeAcademicYear') ? app('activeAcademicYear') : AcademicYear::where('is_current', true)->first();
        $activeTerm = app()->bound('activeTerm') ? app('activeTerm') : Term::where('is_current', true)->first();

        $canManageAll = $user->hasPermission('academics.manage');

        $lessonPlansQuery = LessonPlan::with(['teacher', 'schoolClass', 'subject', 'term'])->latest();
        $schemesQuery = SchemeOfWork::with(['teacher', 'schoolClass', 'subject', 'coverageItems'])->latest();
        $assignmentsQuery = Assignment::with(['teacher', 'schoolClass', 'subject'])->withCount('submissions')->latest();

        if (! $canManageAll && $staff) {
            $lessonPlansQuery->where('teacher_id', $staff->id);
            $schemesQuery->where('teacher_id', $staff->id);
            $assignmentsQuery->where('teacher_id', $staff->id);
        } elseif (! $canManageAll && ! $staff) {
            $lessonPlansQuery->whereRaw('1 = 0');
            $schemesQuery->whereRaw('1 = 0');
            $assignmentsQuery->whereRaw('1 = 0');
        }

        return view('academics.operations.index', [
            'tab' => $tab,
            'activeYear' => $activeYear,
            'activeTerm' => $activeTerm,
            'staffProfile' => $staff,
            'classes' => SchoolClass::where('is_active', true)->orderBy('sequence_order')->get(),
            'streams' => ClassStream::with('schoolClass')->where('is_active', true)->get(),
            'programmes' => Programme::where('is_active', true)->get(),
            'subjects' => Subject::where('is_active', true)->orderBy('name')->get(),
            'teachers' => Staff::where('staff_category', 'teaching')->where('employment_status', 'active')->orderBy('surname')->get(),
            'classSubjects' => ClassSubject::with(['schoolClass', 'subject', 'programme'])
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->get(),
            'classTeachers' => ClassTeacherAssignment::with(['staff', 'schoolClass', 'stream'])
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->get(),
            'subjectAssignments' => TeacherSubjectAssignment::with(['staff', 'schoolClass', 'stream', 'subject'])
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->get(),
            'lessonPlans' => $lessonPlansQuery->paginate(15)->withQueryString(),
            'schemes' => $schemesQuery->get(),
            'assignments' => $assignmentsQuery->get(),
        ]);
    }

    public function storeClassSubject(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'programme_id' => ['nullable', 'integer', 'exists:programmes,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'periods_per_week' => ['required', 'integer', 'min:1', 'max:20'],
            'is_compulsory' => ['nullable', 'boolean'],
        ]);

        ClassSubject::updateOrCreate(
            [
                'class_id' => $validated['class_id'],
                'subject_id' => $validated['subject_id'],
                'programme_id' => $validated['programme_id'] ?? null,
                'academic_year_id' => $validated['academic_year_id'],
            ],
            [
                'is_compulsory' => $request->boolean('is_compulsory', true),
                'periods_per_week' => $validated['periods_per_week'],
            ]
        );

        $this->audit->log('academics', 'assign_class_subject', 'Assigned subject to class curriculum');
        return redirect()->route('academics.operations.index', ['tab' => 'allocations'])->with('success', 'Class subject saved.');
    }

    public function assignClassTeacher(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'staff_id' => ['required', 'integer', 'exists:staff,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'stream_id' => ['nullable', 'integer', 'exists:class_streams,id'],
            'is_assistant' => ['nullable', 'boolean'],
        ]);

        ClassTeacherAssignment::updateOrCreate(
            [
                'academic_year_id' => $validated['academic_year_id'],
                'class_id' => $validated['class_id'],
                'stream_id' => $validated['stream_id'] ?? null,
                'is_assistant' => $request->boolean('is_assistant'),
            ],
            [
                'staff_id' => $validated['staff_id'],
                'is_active' => true,
            ]
        );

        $this->audit->log('academics', 'assign_class_teacher', "Assigned class teacher staff #{$validated['staff_id']} to class #{$validated['class_id']}");
        return redirect()->route('academics.operations.index', ['tab' => 'allocations'])->with('success', 'Class teacher assigned.');
    }

    public function assignSubjectTeacher(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'staff_id' => ['required', 'integer', 'exists:staff,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'stream_id' => ['nullable', 'integer', 'exists:class_streams,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
        ]);

        TeacherSubjectAssignment::updateOrCreate(
            [
                'staff_id' => $validated['staff_id'],
                'academic_year_id' => $validated['academic_year_id'],
                'class_id' => $validated['class_id'],
                'stream_id' => $validated['stream_id'] ?? null,
                'subject_id' => $validated['subject_id'],
            ],
            [
                'is_active' => true,
                'assigned_by' => Auth::id(),
            ]
        );

        $this->audit->log('academics', 'assign_subject_teacher', "Assigned subject teacher staff #{$validated['staff_id']}");
        return redirect()->route('academics.operations.index', ['tab' => 'allocations'])->with('success', 'Subject teacher assigned.');
    }

    public function storeLessonPlan(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $staff = $user->staffProfile;

        $validated = $request->validate([
            'teacher_id' => ['nullable', 'integer', 'exists:staff,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_id' => ['required', 'integer', 'exists:terms,id'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'week_number' => ['required', 'integer', 'min:1', 'max:20'],
            'topic' => ['required', 'string', 'max:180'],
            'objectives' => ['required', 'string'],
            'activities' => ['required', 'string'],
            'resources' => ['nullable', 'string'],
        ]);

        $teacherId = $staff?->id ?? $validated['teacher_id'];
        abort_unless($teacherId, 422, 'A linked teaching staff profile is required to submit a lesson plan.');

        LessonPlan::create([
            ...$validated,
            'teacher_id' => $teacherId,
            'status' => 'submitted',
        ]);

        return redirect()->route('academics.operations.index', ['tab' => 'lesson_plans'])->with('success', 'Lesson plan submitted for review.');
    }

    public function reviewLessonPlan(Request $request, LessonPlan $lessonPlan): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:approved,revision_required'],
            'review_notes' => ['nullable', 'string'],
        ]);

        $lessonPlan->update([
            'status' => $validated['status'],
            'review_notes' => $validated['review_notes'] ?? null,
            'reviewed_by' => Auth::id(),
        ]);

        return redirect()->route('academics.operations.index', ['tab' => 'lesson_plans'])->with('success', 'Lesson plan review recorded.');
    }

    public function storeSchemeOfWork(Request $request): RedirectResponse
    {
        $staff = Auth::user()->staffProfile;
        $validated = $request->validate([
            'teacher_id' => ['nullable', 'integer', 'exists:staff,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_id' => ['required', 'integer', 'exists:terms,id'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:180'],
            'topics_text' => ['required', 'string'],
        ]);

        $teacherId = $staff?->id ?? $validated['teacher_id'];
        abort_unless($teacherId, 422, 'A linked teaching staff profile is required.');

        $topics = array_values(array_filter(array_map('trim', explode("\n", $validated['topics_text']))));
        $scheme = SchemeOfWork::create([
            'teacher_id' => $teacherId,
            'academic_year_id' => $validated['academic_year_id'],
            'term_id' => $validated['term_id'],
            'class_id' => $validated['class_id'],
            'subject_id' => $validated['subject_id'],
            'title' => $validated['title'],
            'topics_json' => $topics,
            'status' => 'approved',
            'approved_by' => Auth::id(),
        ]);

        foreach ($topics as $idx => $topic) {
            SyllabusCoverage::create([
                'scheme_of_work_id' => $scheme->id,
                'topic_name' => $topic,
                'planned_week' => $idx + 1,
                'coverage_percent' => 0,
            ]);
        }

        return redirect()->route('academics.operations.index', ['tab' => 'schemes'])->with('success', 'Scheme of work and syllabus tracker created.');
    }

    public function updateSyllabusCoverage(Request $request, SyllabusCoverage $coverage): RedirectResponse
    {
        $validated = $request->validate([
            'coverage_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'completed_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $coverage->update([...$validated, 'updated_by' => Auth::id()]);

        return redirect()->route('academics.operations.index', ['tab' => 'schemes'])->with('success', 'Syllabus coverage updated.');
    }

    public function storeAssignment(Request $request): RedirectResponse
    {
        $staff = Auth::user()->staffProfile;
        $validated = $request->validate([
            'teacher_id' => ['nullable', 'integer', 'exists:staff,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_id' => ['required', 'integer', 'exists:terms,id'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:180'],
            'instructions' => ['required', 'string'],
            'max_score' => ['required', 'numeric', 'min:1', 'max:200'],
            'due_date' => ['required', 'date'],
        ]);

        $teacherId = $staff?->id ?? $validated['teacher_id'];
        abort_unless($teacherId, 422, 'A linked teaching staff profile is required.');

        Assignment::create([
            ...$validated,
            'teacher_id' => $teacherId,
            'status' => 'published',
        ]);

        return redirect()->route('academics.operations.index', ['tab' => 'assignments'])->with('success', 'Assignment published.');
    }
}
