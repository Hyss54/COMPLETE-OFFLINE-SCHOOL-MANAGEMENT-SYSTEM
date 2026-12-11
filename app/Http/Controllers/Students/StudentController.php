<?php

namespace App\Http\Controllers\Students;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ClassStream;
use App\Models\EducationalLevel;
use App\Models\House;
use App\Models\Programme;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\StudentWithdrawal;
use App\Models\Term;
use App\Services\Student\QrCodeService;
use App\Services\Student\StudentService;
use App\Services\System\SettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class StudentController extends Controller
{
    public function __construct(
        private readonly StudentService $students,
        private readonly QrCodeService $qr,
    ) {}

    public function index(Request $request): View
    {
        $query = Student::with(['currentLevel', 'currentClass', 'currentStream', 'currentProgramme', 'house']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('student_id_number', 'like', "%{$search}%")
                    ->orWhere('admission_number', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('surname', 'like', "%{$search}%");
            });
        }

        if ($levelId = $request->input('level_id')) {
            $query->where('current_level_id', $levelId);
        }
        if ($classId = $request->input('class_id')) {
            $query->where('current_class_id', $classId);
        }
        if ($gender = $request->input('gender')) {
            $query->where('gender', $gender);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $studentList = $query->orderBy('surname')->orderBy('first_name')->paginate(20)->withQueryString();

        return view('students.index', [
            'students' => $studentList,
            'levels' => EducationalLevel::where('is_active', true)->orderBy('sort_order')->get(),
            'classes' => SchoolClass::where('is_active', true)->orderBy('sequence_order')->get(),
        ]);
    }

    public function create(): View
    {
        return view('students.create', [
            'classes' => SchoolClass::with('educationalLevel')->where('is_active', true)->orderBy('sequence_order')->get(),
            'streams' => ClassStream::with('schoolClass')->where('is_active', true)->orderBy('name')->get(),
            'programmes' => Programme::where('is_active', true)->orderBy('name')->get(),
            'houses' => House::where('is_active', true)->orderBy('name')->get(),
            'academicYears' => AcademicYear::orderByDesc('start_date')->get(),
            'terms' => Term::orderBy('term_number')->get(),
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
            'admission_date' => ['required', 'date'],
            'current_class_id' => ['required', 'integer', 'exists:classes,id'],
            'current_stream_id' => ['nullable', 'integer', 'exists:class_streams,id'],
            'current_programme_id' => ['nullable', 'integer', 'exists:programmes,id'],
            'house_id' => ['nullable', 'integer', 'exists:houses,id'],
            'boarding_status' => ['required', 'in:day,boarding'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_id' => ['required', 'integer', 'exists:terms,id'],
            'special_support_notes' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'guardian_name' => ['nullable', 'string', 'max:150'],
            'guardian_relationship' => ['nullable', 'string', 'max:50'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'guardian_email' => ['nullable', 'email', 'max:150'],
            'guardian_occupation' => ['nullable', 'string', 'max:100'],
        ]);

        $student = $this->students->registerDirectly($validated, $request->file('photo'));

        return redirect()->route('students.show', $student)
            ->with('success', "Student registered with Permanent ID {$student->student_id_number}.");
    }

    public function show(Student $student): View
    {
        $this->authorizeStudentAccess($student);

        $student->load([
            'currentLevel', 'currentClass', 'currentStream', 'currentProgramme', 'house',
            'guardians', 'emergencyContacts', 'documents', 'enrolments.academicYear', 'enrolments.term',
            'enrolments.schoolClass', 'classHistory.academicYear', 'classHistory.schoolClass',
            'transfers.fromClass', 'transfers.toClass', 'withdrawals', 'awards.academicYear',
        ]);

        $qrSvg = $this->qr->svg(route('students.qr-lookup', $student->qr_token), 120);

        return view('students.show', [
            'student' => $student,
            'qrSvg' => $qrSvg,
            'classes' => SchoolClass::where('is_active', true)->orderBy('sequence_order')->get(),
            'streams' => ClassStream::where('is_active', true)->orderBy('name')->get(),
            'programmes' => Programme::where('is_active', true)->orderBy('name')->get(),
            'houses' => House::where('is_active', true)->orderBy('name')->get(),
            'academicYears' => AcademicYear::orderByDesc('start_date')->get(),
            'terms' => Term::orderBy('term_number')->get(),
        ]);
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'surname' => ['required', 'string', 'max:80'],
            'gender' => ['required', 'in:male,female'],
            'date_of_birth' => ['required', 'date'],
            'nationality' => ['required', 'string', 'max:80'],
            'religion' => ['nullable', 'string', 'max:60'],
            'residential_address' => ['required', 'string'],
            'gps_address' => ['nullable', 'string', 'max:40'],
            'current_class_id' => ['required', 'integer', 'exists:classes,id'],
            'current_stream_id' => ['nullable', 'integer', 'exists:class_streams,id'],
            'current_programme_id' => ['nullable', 'integer', 'exists:programmes,id'],
            'house_id' => ['nullable', 'integer', 'exists:houses,id'],
            'boarding_status' => ['required', 'in:day,boarding'],
            'special_support_notes' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $this->students->updateBiodata($student, collect($validated)->except('photo')->all(), $request->file('photo'));

        return back()->with('success', 'Student biodata updated.');
    }

    public function attachGuardian(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'relationship' => ['required', 'string', 'max:50'],
            'phone_primary' => ['required', 'string', 'max:30'],
            'phone_secondary' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'national_id' => ['nullable', 'string', 'max:60'],
            'is_primary' => ['nullable', 'boolean'],
            'is_emergency_contact' => ['nullable', 'boolean'],
            'is_authorized_pickup' => ['nullable', 'boolean'],
        ]);

        $this->students->attachGuardian($student, [
            ...$validated,
            'is_primary' => $request->boolean('is_primary'),
            'is_emergency_contact' => $request->boolean('is_emergency_contact', true),
            'is_authorized_pickup' => $request->boolean('is_authorized_pickup', true),
        ]);

        return back()->with('success', 'Guardian linked to student.');
    }

    public function addEmergencyContact(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'contact_name' => ['required', 'string', 'max:120'],
            'relationship' => ['required', 'string', 'max:50'],
            'phone' => ['required', 'string', 'max:30'],
            'alternate_phone' => ['nullable', 'string', 'max:30'],
            'priority' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        $this->students->addEmergencyContact($student, $validated);

        return back()->with('success', 'Emergency contact added.');
    }

    public function uploadDocument(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'document_type' => ['required', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:150'],
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:5120'],
        ]);

        $this->students->uploadDocument($student, $validated['document_type'], $validated['title'], $request->file('document'));

        return back()->with('success', 'Document uploaded to private student repository.');
    }

    public function downloadDocument(StudentDocument $document): BinaryFileResponse
    {
        if ($document->student) {
            $this->authorizeStudentAccess($document->student);
        } elseif (! Auth::user()->hasPermission('admissions.view')) {
            abort(403, 'Unauthorized document access.');
        }

        $fullPath = Storage::disk('local')->path($document->file_path);
        abort_unless(file_exists($fullPath), 404, 'File not found on local storage.');

        return response()->file($fullPath, [
            'Content-Disposition' => 'inline; filename="' . basename($document->title) . '"',
        ]);
    }

    public function photo(Student $student): BinaryFileResponse
    {
        $this->authorizeStudentAccess($student);
        abort_unless($student->photo_path && Storage::disk('local')->exists($student->photo_path), 404);

        return response()->file(Storage::disk('local')->path($student->photo_path));
    }

    public function transfer(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'transfer_type' => ['required', 'in:internal_class,external_out,external_in'],
            'to_class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'to_stream_id' => ['nullable', 'integer', 'exists:class_streams,id'],
            'external_school_name' => ['nullable', 'string', 'max:180'],
            'transfer_date' => ['required', 'date'],
            'reason' => ['required', 'string'],
        ]);

        $this->students->processTransfer($student, $validated);

        return back()->with('success', 'Student transfer recorded.');
    }

    public function initiateWithdrawal(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'withdrawal_date' => ['required', 'date'],
            'reason' => ['required', 'string'],
        ]);

        $this->students->initiateWithdrawal($student, $validated);

        return back()->with('success', 'Withdrawal request initiated. Complete academic and finance clearance to approve.');
    }

    public function approveWithdrawal(Request $request, StudentWithdrawal $withdrawal): RedirectResponse
    {
        try {
            $this->students->approveWithdrawal(
                $withdrawal,
                $request->boolean('academic_cleared'),
                $request->boolean('finance_cleared')
            );
            return back()->with('success', 'Student withdrawal cleared and approved.');
        } catch (Throwable $e) {
            return back()->withErrors(['withdrawal' => $e->getMessage()]);
        }
    }

    public function recordAward(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_id' => ['nullable', 'integer', 'exists:terms,id'],
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:60'],
            'awarded_date' => ['required', 'date'],
            'description' => ['nullable', 'string'],
        ]);

        $this->students->recordAward($student, $validated);

        return back()->with('success', 'Award recorded on student profile.');
    }

    public function idCard(Student $student, SettingService $settings): View
    {
        $this->authorizeStudentAccess($student);
        $student->load(['currentLevel', 'currentClass', 'currentStream', 'house']);

        return view('students.id-card', [
            'student' => $student,
            'school' => $settings->school(),
            'qrSvg' => $this->qr->svg(route('students.qr-lookup', $student->qr_token), 110),
        ]);
    }

    public function idCardPdf(Student $student, SettingService $settings): Response
    {
        $this->authorizeStudentAccess($student);
        $student->load(['currentLevel', 'currentClass', 'currentStream', 'house']);

        $photoDataUri = null;
        if ($student->photo_path && Storage::disk('local')->exists($student->photo_path)) {
            $bytes = Storage::disk('local')->get($student->photo_path);
            $mime = Storage::disk('local')->mimeType($student->photo_path) ?: 'image/jpeg';
            $photoDataUri = 'data:' . $mime . ';base64,' . base64_encode($bytes);
        }

        $pdf = Pdf::loadView('students.id-card-pdf', [
            'student' => $student,
            'school' => $settings->school(),
            'qrDataUri' => $this->qr->svgDataUri(route('students.qr-lookup', $student->qr_token), 110),
            'photoDataUri' => $photoDataUri,
        ])->setPaper([0, 0, 260, 165], 'portrait');

        return $pdf->stream("id-card-{$student->student_id_number}.pdf");
    }

    public function qrLookup(string $qrToken): View
    {
        $student = Student::with(['currentLevel', 'currentClass', 'currentStream'])
            ->where('qr_token', $qrToken)
            ->firstOrFail();

        return view('students.qr-verify', compact('student'));
    }

    public function myChildren(): View
    {
        $user = Auth::user();
        $guardian = $user->guardianProfile;

        $children = $guardian
            ? $guardian->students()->with(['currentLevel', 'currentClass', 'currentStream'])->get()
            : collect();

        return view('students.my-children', compact('children', 'guardian'));
    }

    public function myProfile(): View|RedirectResponse
    {
        $student = Auth::user()->studentProfile;
        if (! $student) {
            return view('students.no-profile');
        }

        return $this->show($student);
    }

    private function authorizeStudentAccess(Student $student): void
    {
        $user = Auth::user();

        if ($user->hasPermission('students.view') || $user->hasPermission('students.manage')) {
            return;
        }

        if ($user->hasPermission('students.view_self') && $student->user_id === $user->id) {
            return;
        }

        if ($user->hasPermission('students.view_own_children')) {
            $guardian = $user->guardianProfile;
            if ($guardian && $guardian->students()->where('students.id', $student->id)->exists()) {
                return;
            }
        }

        abort(403, 'Access Denied: You are not authorized to view this student record.');
    }
}
