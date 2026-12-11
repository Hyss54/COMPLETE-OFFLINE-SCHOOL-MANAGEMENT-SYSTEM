<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\Classroom;
use App\Models\ClassStream;
use App\Models\Department;
use App\Models\EducationalLevel;
use App\Models\GraduationRequirement;
use App\Models\Period;
use App\Models\Programme;
use App\Models\PromotionRule;
use App\Models\SchoolCalendar;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\SubjectCategory;
use App\Models\Term;
use App\Services\Security\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AcademicStructureController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request): View
    {
        $tab = $request->input('tab', 'years');

        return view('academic.structure.index', [
            'tab' => $tab,
            'academicYears' => AcademicYear::with('terms')->orderByDesc('start_date')->get(),
            'levels' => EducationalLevel::with(['classes.streams.programme', 'programmes.subjects'])->orderBy('sort_order')->get(),
            'classes' => SchoolClass::with(['educationalLevel', 'streams.programme', 'nextClass'])->orderBy('sequence_order')->get(),
            'campuses' => Campus::where('is_active', true)->orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
            'programmes' => Programme::with(['educationalLevel', 'subjects'])->orderBy('name')->get(),
            'subjects' => Subject::with(['department', 'category'])->orderBy('name')->get(),
            'subjectCategories' => SubjectCategory::orderBy('name')->get(),
            'calendars' => SchoolCalendar::with(['academicYear', 'term'])->orderBy('start_date')->get(),
            'classrooms' => Classroom::with('campus')->orderBy('room_code')->get(),
            'periods' => Period::orderBy('period_number')->get(),
            'promotionRules' => PromotionRule::with('educationalLevel')->get(),
            'graduationRequirements' => GraduationRequirement::with(['educationalLevel', 'terminalClass'])->get(),
        ]);
    }

    public function storeAcademicYear(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:40', 'unique:academic_years,name'],
            'code' => ['required', 'string', 'max:20', 'unique:academic_years,code'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_current' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $isCurrent = $request->boolean('is_current');
            if ($isCurrent) {
                AcademicYear::query()->update(['is_current' => false]);
            }
            $year = AcademicYear::create([
                'name' => $validated['name'],
                'code' => strtoupper($validated['code']),
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'is_current' => $isCurrent,
                'status' => $isCurrent ? 'active' : 'planned',
                'created_by' => Auth::id(),
            ]);
            $this->audit->log('academic_structure', 'create_year', "Created academic year {$year->name}", $year);
        });

        return redirect()->route('academic.structure.index', ['tab' => 'years'])->with('success', 'Academic year created.');
    }

    public function activateAcademicYear(AcademicYear $academicYear, Request $request): RedirectResponse
    {
        DB::transaction(function () use ($academicYear, $request) {
            AcademicYear::query()->update(['is_current' => false]);
            $academicYear->update(['is_current' => true, 'status' => 'active', 'updated_by' => Auth::id()]);
            $request->session()->put('active_academic_year_id', $academicYear->id);
            $this->audit->log('academic_structure', 'activate_year', "Activated academic year {$academicYear->name}", $academicYear);
        });

        return redirect()->route('academic.structure.index', ['tab' => 'years'])->with('success', "{$academicYear->name} set as active year.");
    }

    public function storeTerm(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'name' => ['required', 'string', 'max:50'],
            'term_number' => ['required', 'integer', 'min:1', 'max:6'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'next_reopening_date' => ['nullable', 'date'],
            'is_current' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $isCurrent = $request->boolean('is_current');
            if ($isCurrent) {
                Term::query()->update(['is_current' => false]);
            }
            $term = Term::create([
                ...$validated,
                'is_current' => $isCurrent,
                'status' => $isCurrent ? 'active' : 'planned',
                'created_by' => Auth::id(),
            ]);
            $this->audit->log('academic_structure', 'create_term', "Created term {$term->name}", $term);
        });

        return redirect()->route('academic.structure.index', ['tab' => 'years'])->with('success', 'Term created.');
    }

    public function activateTerm(Term $term, Request $request): RedirectResponse
    {
        DB::transaction(function () use ($term, $request) {
            Term::query()->update(['is_current' => false]);
            $term->update(['is_current' => true, 'status' => 'active', 'updated_by' => Auth::id()]);
            AcademicYear::query()->update(['is_current' => false]);
            $term->academicYear()->update(['is_current' => true, 'status' => 'active']);
            $request->session()->put('active_academic_year_id', $term->academic_year_id);
            $request->session()->put('active_term_id', $term->id);
            $this->audit->log('academic_structure', 'activate_term', "Activated {$term->name}", $term);
        });

        return redirect()->route('academic.structure.index', ['tab' => 'years'])->with('success', "{$term->name} set as current term.");
    }

    public function storeLevel(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:educational_levels,name'],
            'code' => ['required', 'string', 'max:20', 'unique:educational_levels,code'],
            'category' => ['required', 'in:kindergarten,primary,jhs,shs,custom'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:100'],
            'grading_mode' => ['required', 'in:competency,numerical,bece,wassce,custom'],
            'has_programmes' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $level = EducationalLevel::create([
            ...$validated,
            'code' => strtoupper($validated['code']),
            'has_programmes' => $request->boolean('has_programmes'),
        ]);

        $this->audit->log('academic_structure', 'create_level', "Added educational level {$level->name}", $level);

        return redirect()->route('academic.structure.index', ['tab' => 'levels'])->with('success', "Educational level {$level->name} added.");
    }

    public function storeClass(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'educational_level_id' => ['required', 'integer', 'exists:educational_levels,id'],
            'name' => ['required', 'string', 'max:80'],
            'code' => ['required', 'string', 'max:20', 'unique:classes,code'],
            'sequence_order' => ['required', 'integer', 'min:1', 'max:100'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'is_terminal_class' => ['nullable', 'boolean'],
            'next_class_id' => ['nullable', 'integer', 'exists:classes,id'],
        ]);

        $cls = SchoolClass::create([
            ...$validated,
            'code' => strtoupper($validated['code']),
            'is_terminal_class' => $request->boolean('is_terminal_class'),
        ]);

        $this->audit->log('academic_structure', 'create_class', "Added class {$cls->name}", $cls);

        return redirect()->route('academic.structure.index', ['tab' => 'levels'])->with('success', "Class {$cls->name} added.");
    }

    public function storeStream(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'campus_id' => ['nullable', 'integer', 'exists:campuses,id'],
            'programme_id' => ['nullable', 'integer', 'exists:programmes,id'],
            'name' => ['required', 'string', 'max:50'],
            'code' => ['required', 'string', 'max:30', 'unique:class_streams,code'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        $stream = ClassStream::create([
            ...$validated,
            'code' => strtoupper($validated['code']),
        ]);

        $this->audit->log('academic_structure', 'create_stream', "Added class arm {$stream->name}", $stream);

        return redirect()->route('academic.structure.index', ['tab' => 'levels'])->with('success', "Class arm {$stream->name} added.");
    }

    public function storeDepartment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:departments,name'],
            'code' => ['required', 'string', 'max:20', 'unique:departments,code'],
            'type' => ['required', 'in:academic,administrative,support'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $dept = Department::create([...$validated, 'code' => strtoupper($validated['code'])]);
        $this->audit->log('academic_structure', 'create_department', "Added department {$dept->name}", $dept);

        return redirect()->route('academic.structure.index', ['tab' => 'departments'])->with('success', "Department {$dept->name} created.");
    }

    public function storeProgramme(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'educational_level_id' => ['required', 'integer', 'exists:educational_levels,id'],
            'name' => ['required', 'string', 'max:100', 'unique:programmes,name'],
            'code' => ['required', 'string', 'max:20', 'unique:programmes,code'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $prog = Programme::create([...$validated, 'code' => strtoupper($validated['code'])]);
        $this->audit->log('academic_structure', 'create_programme', "Added programme {$prog->name}", $prog);

        return redirect()->route('academic.structure.index', ['tab' => 'programmes'])->with('success', "Programme {$prog->name} created.");
    }

    public function syncProgrammeSubjects(Request $request, Programme $programme): RedirectResponse
    {
        $validated = $request->validate([
            'core_subject_ids' => ['nullable', 'array'],
            'core_subject_ids.*' => ['integer', 'exists:subjects,id'],
            'elective_subject_ids' => ['nullable', 'array'],
            'elective_subject_ids.*' => ['integer', 'exists:subjects,id'],
        ]);

        $sync = [];
        foreach ($validated['core_subject_ids'] ?? [] as $sid) {
            $sync[$sid] = ['is_core' => true, 'combination_group' => 'Core'];
        }
        foreach ($validated['elective_subject_ids'] ?? [] as $sid) {
            if (! isset($sync[$sid])) {
                $sync[$sid] = ['is_core' => false, 'combination_group' => "{$programme->name} Elective"];
            }
        }

        $programme->subjects()->sync($sync);
        $this->audit->log('academic_structure', 'update_programme_subjects', "Updated subject combination for {$programme->name}", $programme);

        return redirect()->route('academic.structure.index', ['tab' => 'programmes'])->with('success', "Subject combination updated for {$programme->name}.");
    }

    public function storeSubject(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:20', 'unique:subjects,code'],
            'short_name' => ['nullable', 'string', 'max:30'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'subject_category_id' => ['required', 'integer', 'exists:subject_categories,id'],
            'is_elective' => ['nullable', 'boolean'],
        ]);

        $subject = Subject::create([
            ...$validated,
            'code' => strtoupper($validated['code']),
            'is_elective' => $request->boolean('is_elective'),
        ]);

        $this->audit->log('academic_structure', 'create_subject', "Created subject {$subject->name}", $subject);

        return redirect()->route('academic.structure.index', ['tab' => 'subjects'])->with('success', "Subject {$subject->name} added.");
    }

    public function storeCalendarEvent(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_id' => ['nullable', 'integer', 'exists:terms,id'],
            'title' => ['required', 'string', 'max:150'],
            'event_type' => ['required', 'in:holiday,exam,midterm,sports,pta,vacation,other'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'description' => ['nullable', 'string'],
        ]);

        $event = SchoolCalendar::create([...$validated, 'created_by' => Auth::id()]);
        $this->audit->log('academic_structure', 'create_calendar_event', "Added calendar event {$event->title}", $event);

        return redirect()->route('academic.structure.index', ['tab' => 'calendar'])->with('success', 'Calendar event added.');
    }

    public function storeClassroom(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'campus_id' => ['nullable', 'integer', 'exists:campuses,id'],
            'name' => ['required', 'string', 'max:80'],
            'room_code' => ['required', 'string', 'max:30', 'unique:classrooms,room_code'],
            'building' => ['nullable', 'string', 'max:80'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'room_type' => ['required', 'in:classroom,lab,ict,library,hall,other'],
        ]);

        $room = Classroom::create([...$validated, 'room_code' => strtoupper($validated['room_code'])]);
        $this->audit->log('academic_structure', 'create_classroom', "Added classroom {$room->name}", $room);

        return redirect()->route('academic.structure.index', ['tab' => 'calendar'])->with('success', "Classroom {$room->name} added.");
    }

    public function storePromotionRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'educational_level_id' => ['required', 'integer', 'exists:educational_levels,id'],
            'name' => ['required', 'string', 'max:120'],
            'min_average_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'min_attendance_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_failed_subjects' => ['required', 'integer', 'min:0', 'max:20'],
            'require_core_pass' => ['nullable', 'boolean'],
            'auto_recommend' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        $rule = PromotionRule::create([
            ...$validated,
            'require_core_pass' => $request->boolean('require_core_pass'),
            'auto_recommend' => $request->boolean('auto_recommend'),
        ]);

        $this->audit->log('academic_structure', 'create_promotion_rule', "Added promotion rule {$rule->name}", $rule);

        return redirect()->route('academic.structure.index', ['tab' => 'rules'])->with('success', 'Promotion rule saved.');
    }

    public function storeGraduationRequirement(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'educational_level_id' => ['required', 'integer', 'exists:educational_levels,id'],
            'terminal_class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'name' => ['required', 'string', 'max:120'],
            'min_overall_average' => ['required', 'numeric', 'min:0', 'max:100'],
            'min_attendance_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'require_fee_clearance' => ['nullable', 'boolean'],
            'require_library_clearance' => ['nullable', 'boolean'],
            'certificate_title' => ['nullable', 'string', 'max:150'],
        ]);

        $req = GraduationRequirement::create([
            ...$validated,
            'require_fee_clearance' => $request->boolean('require_fee_clearance'),
            'require_library_clearance' => $request->boolean('require_library_clearance'),
        ]);

        $this->audit->log('academic_structure', 'create_graduation_req', "Added graduation requirement {$req->name}", $req);

        return redirect()->route('academic.structure.index', ['tab' => 'rules'])->with('success', 'Graduation requirement saved.');
    }
}
