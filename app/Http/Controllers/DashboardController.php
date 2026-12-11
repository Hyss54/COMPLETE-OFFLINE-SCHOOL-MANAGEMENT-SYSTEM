<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\ClassStream;
use App\Models\Department;
use App\Models\EducationalLevel;
use App\Models\Examination;
use App\Models\Expense;
use App\Models\FinancialAdjustment;
use App\Models\LeaveApplication;
use App\Models\LoginLog;
use App\Models\Programme;
use App\Models\Role;
use App\Models\SchoolCalendar;
use App\Models\SchoolClass;
use App\Models\SchoolEvent;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentAdmission;
use App\Models\StudentAttendance;
use App\Models\StudentInvoice;
use App\Models\StudentPayment;
use App\Models\Subject;
use App\Models\User;
use App\Services\System\ServerHealthService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(ServerHealthService $health): View
    {
        /** @var User $user */
        $user = Auth::user()->load('roles', 'departments');
        $primaryRole = $user->primaryRole();
        $activeYear = app()->bound('activeAcademicYear') ? app('activeAcademicYear') : AcademicYear::where('is_current', true)->first();

        $levels = EducationalLevel::withCount(['classes', 'programmes'])
            ->with(['classes' => fn ($q) => $q->withCount('streams')])
            ->withCount(['students' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('sort_order')
            ->get();

        $levelChartData = [
            'labels' => $levels->pluck('name')->values()->all(),
            'classes' => $levels->pluck('classes_count')->values()->all(),
            'streams' => $levels->map(fn ($lvl) => $lvl->classes->sum('streams_count'))->values()->all(),
            'students' => $levels->pluck('students_count')->values()->all(),
        ];

        $today = now()->toDateString();
        $todayAttTotal = StudentAttendance::whereDate('attendance_date', $today)->count();
        $todayPresent = StudentAttendance::whereDate('attendance_date', $today)->whereIn('status', ['present', 'late'])->count();
        $todayAbsent = StudentAttendance::whereDate('attendance_date', $today)->where('status', 'absent')->count();

        $canFinance = $user->hasPermission('finance.view');

        $stats = [
            'total_students' => Student::where('status', 'active')->count(),
            'male_students' => Student::where('status', 'active')->where('gender', 'male')->count(),
            'female_students' => Student::where('status', 'active')->where('gender', 'female')->count(),
            'new_admissions' => StudentAdmission::where('status', 'enrolled')->count(),
            'withdrawn_students' => Student::where('status', 'withdrawn')->count(),
            'pending_admissions' => StudentAdmission::whereIn('status', ['submitted', 'under_review', 'assessed'])->count(),
            'teaching_staff' => Staff::where('staff_category', 'teaching')->where('employment_status', 'active')->count(),
            'non_teaching_staff' => Staff::where('staff_category', 'non_teaching')->where('employment_status', 'active')->count(),
            'today_attendance_pct' => $todayAttTotal > 0 ? round(($todayPresent / $todayAttTotal) * 100, 1) : 100.0,
            'today_absent' => $todayAbsent,
            'total_users' => User::count(),
            'active_users' => User::where('is_active', true)->count(),
            'total_roles' => Role::count(),
            'total_levels' => $levels->count(),
            'total_classes' => SchoolClass::count(),
            'total_streams' => ClassStream::count(),
            'total_departments' => Department::count(),
            'total_programmes' => Programme::count(),
            'total_subjects' => Subject::count(),
            'total_fee_collections' => $canFinance ? StudentPayment::where('status', 'completed')->sum('amount') : null,
            'outstanding_school_fees' => $canFinance ? StudentInvoice::whereIn('status', ['unpaid', 'partial'])->sum('balance') : null,
            'total_expenses_paid' => $canFinance ? Expense::where('status', 'paid')->sum('amount') : null,
            'pending_approvals' => ($user->hasPermission('finance.approve_adjustments') ? FinancialAdjustment::where('status', 'pending')->count() : 0)
                + ($user->hasPermission('hr.manage') ? LeaveApplication::where('status', 'pending')->count() : 0),
        ];

        $upcomingEvents = $activeYear
            ? SchoolCalendar::where('academic_year_id', $activeYear->id)
                ->whereDate('end_date', '>=', $today)
                ->orderBy('start_date')
                ->limit(4)
                ->get()
            : collect();

        $schoolEvents = SchoolEvent::whereDate('event_date', '>=', $today)->orderBy('event_date')->limit(4)->get();
        $upcomingExams = Examination::whereDate('end_date', '>=', $today)->orderBy('start_date')->limit(4)->get();
        $recentAnnouncements = Announcement::latest('published_at')->limit(4)->get();

        $recentAudits = $user->hasPermission('audit.view')
            ? AuditLog::with('user:id,full_name,username')->latest('created_at')->limit(8)->get()
            : collect();

        $recentLogins = $user->hasPermission('audit.view')
            ? LoginLog::with('user:id,full_name,username')->latest('logged_at')->limit(6)->get()
            : collect();

        return view('dashboard.index', [
            'user' => $user,
            'primaryRole' => $primaryRole,
            'stats' => $stats,
            'levels' => $levels,
            'levelChartData' => $levelChartData,
            'upcomingEvents' => $upcomingEvents,
            'schoolEvents' => $schoolEvents,
            'upcomingExams' => $upcomingExams,
            'recentAnnouncements' => $recentAnnouncements,
            'recentAudits' => $recentAudits,
            'recentLogins' => $recentLogins,
            'serverHealth' => $health->status(),
        ]);
    }
}
