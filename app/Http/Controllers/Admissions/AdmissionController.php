<?php

namespace App\Http\Controllers\Admissions;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ClassStream;
use App\Models\EducationalLevel;
use App\Models\House;
use App\Models\Programme;
use App\Models\SchoolClass;
use App\Models\StudentAdmission;
use App\Models\Term;
use App\Services\Student\AdmissionService;
use App\Services\System\SettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Throwable;

class AdmissionController extends Controller
{
    public function __construct(private readonly AdmissionService $admissions) {}

    public function index(Request $request): View
    {
        $query = StudentAdmission::with(['preferredLevel', 'preferredClass', 'preferredProgramme', 'enrolledStudent']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('application_no', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('surname', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($levelId = $request->input('level_id')) {
            $query->where('preferred_level_id', $levelId);
        }

        $applications = $query->latest()->paginate(15)->withQueryString();
        $levels = EducationalLevel::where('is_active', true)->orderBy('sort_order')->get();

        $counts = [
            'pending' => StudentAdmission::whereIn('status', ['submitted', 'under_review', 'assessed'])->count(),
            'enrolled' => StudentAdmission::where('status', 'enrolled')->count(),
            'rejected' => StudentAdmission::where('status', 'rejected')->count(),
            'total' => StudentAdmission::count(),
        ];

        return view('admissions.index', compact('applications', 'levels', 'counts'));
    }

    public function create(): View
    {
        return view('admissions.create', [
            'levels' => EducationalLevel::with(['classes' => fn ($q) => $q->where('is_active', true)->orderBy('sequence_order')])->where('is_active', true)->orderBy('sort_order')->get(),
            'classes' => SchoolClass::with('educationalLevel')->where('is_active', true)->orderBy('sequence_order')->get(),
            'programmes' => Programme::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'surname' => ['required', 'string', 'max:80'],
            'gender' => ['required', 'in:male,female'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'nationality' => ['required', 'string', 'max:80'],
            'religion' => ['nullable', 'string', 'max:60'],
            'residential_address' => ['required', 'string'],
            'gps_address' => ['nullable', 'string', 'max:40'],
            'previous_school' => ['nullable', 'string', 'max:150'],
            'preferred_class_id' => ['required', 'integer', 'exists:classes,id'],
            'preferred_programme_id' => ['nullable', 'integer', 'exists:programmes,id'],
            'boarding_preference' => ['required', 'in:day,boarding'],
            'special_support_notes' => ['nullable', 'string'],
            'guardians' => ['required', 'array', 'min:1'],
            'guardians.*.full_name' => ['required', 'string', 'max:150'],
            'guardians.*.relationship' => ['required', 'string', 'max:50'],
            'guardians.*.phone_primary' => ['required', 'string', 'max:30'],
            'guardians.*.email' => ['nullable', 'email', 'max:150'],
            'guardians.*.occupation' => ['nullable', 'string', 'max:100'],
            'guardians.*.is_authorized_pickup' => ['nullable', 'boolean'],
            'guardians.*.is_emergency_contact' => ['nullable', 'boolean'],
            'document_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'document_type' => ['nullable', 'string', 'max:80'],
        ]);

        $docs = [];
        if ($request->hasFile('document_file')) {
            $docs[] = [
                'type' => $validated['document_type'] ?? 'Birth Certificate / Transcript',
                'title' => $request->file('document_file')->getClientOriginalName(),
                'file' => $request->file('document_file'),
            ];
        }

        $admission = $this->admissions->submitApplication($validated, $docs);

        return redirect()->route('admissions.show', $admission)
            ->with('success', "Application {$admission->application_no} submitted successfully.");
    }

    public function show(StudentAdmission $admission): View
    {
        $admission->load(['preferredLevel', 'preferredClass', 'preferredProgramme', 'documents', 'enrolledStudent', 'reviewer', 'approver']);

        return view('admissions.show', [
            'admission' => $admission,
            'classes' => SchoolClass::with('educationalLevel')->where('is_active', true)->orderBy('sequence_order')->get(),
            'streams' => ClassStream::with('schoolClass')->where('is_active', true)->orderBy('name')->get(),
            'programmes' => Programme::where('is_active', true)->orderBy('name')->get(),
            'houses' => House::where('is_active', true)->orderBy('name')->get(),
            'academicYears' => AcademicYear::orderByDesc('start_date')->get(),
            'terms' => Term::orderBy('term_number')->get(),
        ]);
    }

    public function assess(Request $request, StudentAdmission $admission): RedirectResponse
    {
        $validated = $request->validate([
            'entrance_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'entrance_notes' => ['nullable', 'string'],
            'status' => ['required', 'in:under_review,assessed'],
        ]);

        $this->admissions->recordAssessment($admission, $validated);

        return back()->with('success', 'Assessment and review details updated.');
    }

    public function reject(Request $request, StudentAdmission $admission): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $this->admissions->reject($admission, $validated['rejection_reason']);
            return back()->with('success', 'Application rejected.');
        } catch (Throwable $e) {
            return back()->withErrors(['admission' => $e->getMessage()]);
        }
    }

    public function approveAndEnroll(Request $request, StudentAdmission $admission): RedirectResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'stream_id' => ['nullable', 'integer', 'exists:class_streams,id'],
            'programme_id' => ['nullable', 'integer', 'exists:programmes,id'],
            'house_id' => ['nullable', 'integer', 'exists:houses,id'],
            'boarding_status' => ['required', 'in:day,boarding'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_id' => ['required', 'integer', 'exists:terms,id'],
            'admission_date' => ['required', 'date'],
            'create_student_account' => ['nullable', 'boolean'],
            'create_guardian_account' => ['nullable', 'boolean'],
        ]);

        try {
            $student = $this->admissions->approveAndEnroll($admission, [
                ...$validated,
                'create_student_account' => $request->boolean('create_student_account'),
                'create_guardian_account' => $request->boolean('create_guardian_account'),
            ]);

            return redirect()->route('students.show', $student)
                ->with('success', "Admission approved! Permanent Student ID {$student->student_id_number} issued.");
        } catch (Throwable $e) {
            return back()->withErrors(['admission' => $e->getMessage()]);
        }
    }

    public function printFormPdf(StudentAdmission $admission, SettingService $settings): Response
    {
        $admission->load(['preferredLevel', 'preferredClass', 'preferredProgramme']);
        $pdf = Pdf::loadView('admissions.pdf-form', [
            'admission' => $admission,
            'school' => $settings->school(),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("admission-{$admission->application_no}.pdf");
    }
}
