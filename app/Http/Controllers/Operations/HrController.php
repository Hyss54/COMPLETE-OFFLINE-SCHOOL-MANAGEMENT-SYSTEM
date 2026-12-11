<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Department;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\PayrollRecord;
use App\Models\Role;
use App\Models\Staff;
use App\Models\StaffAppraisal;
use App\Models\StaffDocument;
use App\Models\StaffPosition;
use App\Models\StaffQualification;
use App\Services\Operations\HrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class HrController extends Controller
{
    public function __construct(private readonly HrService $hr) {}

    public function index(Request $request): View
    {
        $tab = $request->input('tab', 'staff');
        $query = Staff::with(['department', 'position', 'user']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(fn ($q) => $q
                ->where('staff_id_number', 'like', "%{$search}%")
                ->orWhere('first_name', 'like', "%{$search}%")
                ->orWhere('surname', 'like', "%{$search}%"));
        }

        if ($cat = $request->input('category')) {
            $query->where('staff_category', $cat);
        }

        $staffList = $query->orderBy('surname')->paginate(20)->withQueryString();
        $leaveApplications = LeaveApplication::with(['staff', 'leaveType'])->latest()->paginate(15, ['*'], 'leave_page');
        $payrollRecords = Auth::user()->hasPermission('hr.payroll')
            ? PayrollRecord::with('staff')->latest('pay_year')->latest('pay_month')->paginate(20, ['*'], 'pay_page')
            : collect();

        return view('operations.hr.index', [
            'tab' => $tab,
            'staffList' => $staffList,
            'allStaff' => Staff::where('employment_status', 'active')->orderBy('surname')->get(),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'positions' => StaffPosition::orderBy('title')->get(),
            'roles' => Role::orderBy('name')->get(),
            'leaveTypes' => LeaveType::orderBy('name')->get(),
            'leaveApplications' => $leaveApplications,
            'payrollRecords' => $payrollRecords,
        ]);
    }

    public function storeStaff(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'surname' => ['required', 'string', 'max:80'],
            'gender' => ['required', 'in:male,female'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'residential_address' => ['required', 'string'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'staff_position_id' => ['required', 'integer', 'exists:staff_positions,id'],
            'staff_category' => ['required', 'in:teaching,non_teaching'],
            'employment_date' => ['required', 'date'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'create_user_account' => ['nullable', 'boolean'],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
        ]);

        $staff = $this->hr->registerStaff([
            ...$validated,
            'create_user_account' => $request->boolean('create_user_account'),
        ]);

        return redirect()->route('hr.show', $staff)->with('success', "Staff {$staff->staff_id_number} registered.");
    }

    public function show(Staff $staff): View
    {
        $staff->load(['department', 'position', 'user', 'qualifications', 'documents', 'leaveApplications.leaveType', 'appraisals.academicYear']);
        $payroll = Auth::user()->hasPermission('hr.payroll') ? $staff->payrollRecords : collect();

        return view('operations.hr.show', [
            'staff' => $staff,
            'payroll' => $payroll,
            'leaveTypes' => LeaveType::orderBy('name')->get(),
            'academicYears' => AcademicYear::orderByDesc('start_date')->get(),
        ]);
    }

    public function addQualification(Request $request, Staff $staff): RedirectResponse
    {
        $validated = $request->validate([
            'qualification_title' => ['required', 'string', 'max:150'],
            'institution' => ['required', 'string', 'max:150'],
            'year_obtained' => ['nullable', 'integer', 'min:1960', 'max:2035'],
            'specialization' => ['nullable', 'string', 'max:120'],
        ]);

        StaffQualification::create(['staff_id' => $staff->id, ...$validated]);
        return back()->with('success', 'Qualification added.');
    }

    public function uploadDocument(Request $request, Staff $staff): RedirectResponse
    {
        $validated = $request->validate([
            'document_type' => ['required', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:150'],
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $path = $request->file('document')->store('staff-documents', 'local');
        StaffDocument::create([
            'staff_id' => $staff->id,
            'document_type' => $validated['document_type'],
            'title' => $validated['title'],
            'file_path' => $path,
            'uploaded_by' => Auth::id(),
        ]);

        return back()->with('success', 'Staff document uploaded.');
    }

    public function downloadDocument(StaffDocument $document): BinaryFileResponse
    {
        $path = Storage::disk('local')->path($document->file_path);
        abort_unless(file_exists($path), 404);
        return response()->file($path);
    }

    public function applyLeave(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'staff_id' => ['required', 'integer', 'exists:staff,id'],
            'leave_type_id' => ['required', 'integer', 'exists:leave_types,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'days_requested' => ['required', 'integer', 'min:1', 'max:180'],
            'reason' => ['required', 'string'],
        ]);

        LeaveApplication::create([...$validated, 'status' => 'pending']);
        return back()->with('success', 'Leave application submitted.');
    }

    public function actOnLeave(Request $request, LeaveApplication $leave): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'review_notes' => ['nullable', 'string'],
        ]);

        $this->hr->actOnLeave($leave, $validated['status'], $validated['review_notes'] ?? null);
        return back()->with('success', "Leave application {$validated['status']}.");
    }

    public function storeAppraisal(Request $request, Staff $staff): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'appraisal_date' => ['required', 'date'],
            'rating_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'strengths' => ['nullable', 'string'],
            'areas_for_improvement' => ['nullable', 'string'],
        ]);

        StaffAppraisal::create(['staff_id' => $staff->id, ...$validated, 'appraised_by' => Auth::id()]);
        return back()->with('success', 'Staff appraisal recorded.');
    }

    public function storePayroll(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'staff_id' => ['required', 'integer', 'exists:staff,id'],
            'pay_month' => ['required', 'integer', 'min:1', 'max:12'],
            'pay_year' => ['required', 'integer', 'min:2020', 'max:2050'],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'allowances' => ['nullable', 'numeric', 'min:0'],
            'deductions' => ['nullable', 'numeric', 'min:0'],
        ]);

        $this->hr->recordPayroll($validated);
        return back()->with('success', 'Payroll record saved.');
    }
}
