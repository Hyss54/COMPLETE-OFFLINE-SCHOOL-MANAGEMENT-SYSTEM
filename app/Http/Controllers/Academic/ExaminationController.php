<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicTranscript;
use App\Models\AcademicYear;
use App\Models\AssessmentScheme;
use App\Models\EducationalLevel;
use App\Models\Examination;
use App\Models\ExaminationSubject;
use App\Models\GradingScale;
use App\Models\ReportCard;
use App\Models\ReportCardComment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentMark;
use App\Models\Subject;
use App\Models\TeacherSubjectAssignment;
use App\Models\Term;
use App\Services\Academic\ExaminationService;
use App\Services\System\SettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ExaminationController extends Controller
{
    public function __construct(private readonly ExaminationService $exams) {}

    public function index(): View
    {
        return view('academics.exams.index', [
            'examinations' => Examination::with(['academicYear', 'term', 'educationalLevel', 'assessmentScheme', 'gradingScale'])
                ->latest()
                ->paginate(15),
            'academicYears' => AcademicYear::orderByDesc('start_date')->get(),
            'terms' => Term::orderBy('term_number')->get(),
            'levels' => EducationalLevel::where('is_active', true)->orderBy('sort_order')->get(),
            'schemes' => AssessmentScheme::with('educationalLevel')->get(),
            'scales' => GradingScale::with('details')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_id' => ['required', 'integer', 'exists:terms,id'],
            'educational_level_id' => ['required', 'integer', 'exists:educational_levels,id'],
            'assessment_scheme_id' => ['required', 'integer', 'exists:assessment_schemes,id'],
            'grading_scale_id' => ['required', 'integer', 'exists:grading_scales,id'],
            'name' => ['required', 'string', 'max:150'],
            'exam_type' => ['required', 'in:midterm,end_of_term,mock,bece_prep,wassce_prep'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $exam = $this->exams->createExamination($validated);

        return redirect()->route('academics.exams.show', $exam)->with('success', "Examination '{$exam->name}' created.");
    }

    public function show(Examination $examination): View
    {
        $examination->load([
            'academicYear', 'term', 'educationalLevel', 'assessmentScheme', 'gradingScale.details',
            'examSubjects.schoolClass', 'examSubjects.subject', 'approvals.actor',
        ]);

        $classes = SchoolClass::where('educational_level_id', $examination->educational_level_id)
            ->where('is_active', true)
            ->orderBy('sequence_order')
            ->get();

        return view('academics.exams.show', [
            'exam' => $examination,
            'classes' => $classes,
            'subjects' => Subject::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function addExamSubject(Request $request, Examination $examination): RedirectResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
        ]);

        $scheme = $examination->assessmentScheme;
        ExaminationSubject::firstOrCreate(
            [
                'examination_id' => $examination->id,
                'class_id' => $validated['class_id'],
                'subject_id' => $validated['subject_id'],
            ],
            [
                'max_ca_score' => $scheme->ca_weight_percent,
                'max_exam_score' => $scheme->exam_weight_percent,
                'verification_status' => 'pending',
            ]
        );

        return back()->with('success', 'Subject added to examination schedule.');
    }

    public function marksEntry(ExaminationSubject $examSubject): View
    {
        $this->authorizeMarksSubject($examSubject);
        $examSubject->load(['examination.gradingScale.details', 'schoolClass', 'subject']);

        $students = Student::where('current_class_id', $examSubject->class_id)
            ->where('status', 'active')
            ->orderBy('surname')
            ->get();

        $existingMarks = StudentMark::where('examination_subject_id', $examSubject->id)
            ->get()
            ->keyBy('student_id');

        return view('academics.exams.marks', compact('examSubject', 'students', 'existingMarks'));
    }

    public function saveMarks(Request $request, ExaminationSubject $examSubject): RedirectResponse
    {
        $this->authorizeMarksSubject($examSubject);

        $validated = $request->validate([
            'marks' => ['required', 'array'],
            'marks.*.ca_score' => ['nullable', 'numeric', 'min:0'],
            'marks.*.exam_score' => ['nullable', 'numeric', 'min:0'],
            'marks.*.competency_level' => ['nullable', 'string', 'max:40'],
            'marks.*.is_absent' => ['nullable', 'boolean'],
        ]);

        try {
            $this->exams->saveMarks($examSubject, $validated['marks']);
            return back()->with('success', 'Marks saved and grades calculated.');
        } catch (Throwable $e) {
            return back()->withErrors(['marks' => $e->getMessage()]);
        }
    }

    public function verifySubject(ExaminationSubject $examSubject): RedirectResponse
    {
        $this->exams->verifyExamSubject($examSubject);
        return back()->with('success', 'Subject marks verified.');
    }

    public function approve(Request $request, Examination $examination): RedirectResponse
    {
        $validated = $request->validate([
            'stage' => ['required', 'in:exam_officer,asst_head_academic,headmaster'],
            'decision' => ['required', 'in:approved,returned'],
            'comments' => ['nullable', 'string'],
        ]);

        $this->exams->actOnApproval($examination, $validated['stage'], $validated['decision'], $validated['comments'] ?? null);

        return back()->with('success', 'Examination approval workflow updated.');
    }

    public function publish(Examination $examination): RedirectResponse
    {
        try {
            $this->exams->publishResults($examination);
            return back()->with('success', 'Results approved & published! Report cards are now generated.');
        } catch (Throwable $e) {
            return back()->withErrors(['exam' => $e->getMessage()]);
        }
    }

    public function broadsheet(Request $request, Examination $examination): View|StreamedResponse
    {
        $examination->load(['academicYear', 'term', 'educationalLevel']);
        $classes = SchoolClass::where('educational_level_id', $examination->educational_level_id)->orderBy('sequence_order')->get();
        $classId = (int) ($request->input('class_id') ?: $classes->first()?->id);

        $examSubjects = ExaminationSubject::with('subject')
            ->where('examination_id', $examination->id)
            ->where('class_id', $classId)
            ->get();

        $students = Student::where('current_class_id', $classId)->where('status', 'active')->orderBy('surname')->get();
        $marks = StudentMark::where('examination_id', $examination->id)
            ->where('class_id', $classId)
            ->get()
            ->groupBy('student_id');

        $reportCards = ReportCard::where('examination_id', $examination->id)
            ->where('class_id', $classId)
            ->get()
            ->keyBy('student_id');

        if ($request->input('export') === 'csv') {
            $filename = "broadsheet-{$examination->id}-class-{$classId}.csv";
            return response()->streamDownload(function () use ($students, $examSubjects, $marks, $reportCards) {
                $out = fopen('php://output', 'w');
                $header = ['Student ID', 'Student Name'];
                foreach ($examSubjects as $es) {
                    $header[] = $es->subject->short_name ?? $es->subject->code;
                }
                $header[] = 'Total';
                $header[] = 'Average';
                $header[] = 'Position';
                fputcsv($out, $header);

                foreach ($students as $st) {
                    $row = [$st->student_id_number, $st->full_name];
                    $stMarks = ($marks[$st->id] ?? collect())->keyBy('subject_id');
                    foreach ($examSubjects as $es) {
                        $row[] = $stMarks[$es->subject_id]->total_score ?? '-';
                    }
                    $card = $reportCards[$st->id] ?? null;
                    $row[] = $card?->total_marks ?? '-';
                    $row[] = $card?->average_score ?? '-';
                    $row[] = $card?->class_position ?? '-';
                    fputcsv($out, $row);
                }
                fclose($out);
            }, $filename, ['Content-Type' => 'text/csv']);
        }

        return view('academics.exams.broadsheet', compact('examination', 'classes', 'classId', 'examSubjects', 'students', 'marks', 'reportCards'));
    }

    public function reportCard(ReportCard $reportCard, SettingService $settings): View
    {
        $this->authorizeReportCard($reportCard);
        $reportCard->load(['examination.academicYear', 'examination.term', 'examination.assessmentScheme', 'student.currentLevel', 'schoolClass', 'comments.author']);
        $marks = StudentMark::with('subject')
            ->where('examination_id', $reportCard->examination_id)
            ->where('student_id', $reportCard->student_id)
            ->get();

        return view('academics.exams.report-card', [
            'card' => $reportCard,
            'marks' => $marks,
            'school' => $settings->school(),
        ]);
    }

    public function reportCardPdf(ReportCard $reportCard, SettingService $settings): Response
    {
        $this->authorizeReportCard($reportCard);
        $reportCard->load(['examination.academicYear', 'examination.term', 'examination.assessmentScheme', 'student.currentLevel', 'schoolClass', 'comments']);
        $marks = StudentMark::with('subject')
            ->where('examination_id', $reportCard->examination_id)
            ->where('student_id', $reportCard->student_id)
            ->get();

        $pdf = Pdf::loadView('academics.exams.report-card-pdf', [
            'card' => $reportCard,
            'marks' => $marks,
            'school' => $settings->school(),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("report-card-{$reportCard->student->student_id_number}.pdf");
    }

    public function saveComment(Request $request, ReportCard $reportCard): RedirectResponse
    {
        $validated = $request->validate([
            'author_role' => ['required', 'in:class_teacher,house_master,headmaster'],
            'comment' => ['required', 'string', 'max:600'],
        ]);

        ReportCardComment::updateOrCreate(
            ['report_card_id' => $reportCard->id, 'author_role' => $validated['author_role']],
            ['comment' => $validated['comment'], 'author_id' => Auth::id()]
        );

        return back()->with('success', 'Report card remark saved.');
    }

    public function transcript(Student $student, SettingService $settings): View
    {
        $marksByYear = StudentMark::with(['examination.academicYear', 'examination.term', 'subject', 'schoolClass'])
            ->where('student_id', $student->id)
            ->whereHas('examination', fn ($q) => $q->where('status', 'published'))
            ->get()
            ->groupBy(fn ($m) => $m->examination->academicYear->name . ' — ' . $m->examination->term->name);

        $years = AcademicYear::orderBy('start_date')->get();
        if ($years->isNotEmpty() && $marksByYear->isNotEmpty()) {
            AcademicTranscript::create([
                'transcript_no' => 'TR-' . now()->format('YmdHis') . '-' . $student->id,
                'student_id' => $student->id,
                'from_year_id' => $years->first()->id,
                'to_year_id' => $years->last()->id,
                'generated_by' => Auth::id(),
                'snapshot_json' => ['terms_count' => $marksByYear->count()],
                'issued_at' => now(),
            ]);
        }

        return view('academics.exams.transcript', [
            'student' => $student->load('currentLevel', 'currentClass'),
            'marksByTerm' => $marksByYear,
            'school' => $settings->school(),
        ]);
    }

    public function myResults(): View
    {
        $user = Auth::user();
        $studentIds = collect();

        if ($user->studentProfile) {
            $studentIds->push($user->studentProfile->id);
        }
        if ($user->guardianProfile) {
            $studentIds = $studentIds->merge($user->guardianProfile->students()->pluck('students.id'));
        }

        $cards = ReportCard::with(['examination.academicYear', 'examination.term', 'schoolClass', 'student'])
            ->whereIn('student_id', $studentIds->unique())
            ->where('is_published', true)
            ->latest('generated_at')
            ->get();

        return view('academics.exams.my-results', compact('cards'));
    }

    private function authorizeMarksSubject(ExaminationSubject $examSubject): void
    {
        $user = Auth::user();
        if ($user->hasPermission('exams.manage') || $user->hasPermission('exams.approve')) {
            return;
        }

        $staff = $user->staffProfile;
        if (! $staff) {
            abort(403, 'Access Denied: Teacher profile not linked.');
        }

        $assigned = TeacherSubjectAssignment::where('staff_id', $staff->id)
            ->where('class_id', $examSubject->class_id)
            ->where('subject_id', $examSubject->subject_id)
            ->where('is_active', true)
            ->exists();

        abort_unless($assigned, 403, 'Access Denied: You are not assigned to teach this subject in this class.');
    }

    private function authorizeReportCard(ReportCard $card): void
    {
        $user = Auth::user();
        if ($user->hasPermission('exams.view') && ! $user->hasRole(['parent', 'student'])) {
            return;
        }

        if (! $card->is_published) {
            abort(403, 'Results have not been published yet.');
        }

        if ($user->studentProfile && $card->student_id === $user->studentProfile->id) {
            return;
        }

        if ($user->guardianProfile && $user->guardianProfile->students()->where('students.id', $card->student_id)->exists()) {
            return;
        }

        abort(403, 'Access Denied.');
    }
}
