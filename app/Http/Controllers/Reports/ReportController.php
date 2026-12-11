<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentDisciplinaryRecord;
use App\Models\StudentInvoice;
use App\Services\System\SettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(): View
    {
        return view('reports.index', [
            'classes' => SchoolClass::where('is_active', true)->orderBy('sequence_order')->get(),
        ]);
    }

    public function exportStudents(Request $request, SettingService $settings): Response|StreamedResponse
    {
        abort_unless(Auth::user()->hasPermission('students.view'), 403);

        $students = Student::with(['currentLevel', 'currentClass'])
            ->when($request->input('class_id'), fn ($q, $cid) => $q->where('current_class_id', $cid))
            ->when($request->input('status'), fn ($q, $st) => $q->where('status', $st))
            ->orderBy('surname')
            ->get();

        if ($request->input('format') === 'pdf') {
            $pdf = Pdf::loadView('reports.pdf-students', [
                'students' => $students,
                'school' => $settings->school(),
                'title' => $request->input('status') === 'graduated' ? 'OFFICIAL GRADUATION LIST' : 'STUDENT REGISTER REPORT',
            ])->setPaper('a4', 'landscape');

            return $pdf->stream('student-register-report.pdf');
        }

        return response()->streamDownload(function () use ($students) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Student ID', 'Admission No', 'Full Name', 'Gender', 'Level', 'Class', 'Boarding', 'Status']);
            foreach ($students as $s) {
                fputcsv($out, [$s->student_id_number, $s->admission_number, $s->full_name, $s->gender, $s->currentLevel->name, $s->currentClass->name, $s->boarding_status, $s->status]);
            }
            fclose($out);
        }, 'students-report.csv', ['Content-Type' => 'text/csv']);
    }

    public function exportStaff(): StreamedResponse
    {
        abort_unless(Auth::user()->hasPermission('hr.view'), 403);
        $staff = Staff::with(['position', 'department'])->orderBy('surname')->get();

        return response()->streamDownload(function () use ($staff) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Staff ID', 'Full Name', 'Gender', 'Category', 'Position', 'Department', 'Phone', 'Status']);
            foreach ($staff as $st) {
                fputcsv($out, [$st->staff_id_number, $st->full_name, $st->gender, $st->staff_category, $st->position->title, $st->department?->name ?? '-', $st->phone, $st->employment_status]);
            }
            fclose($out);
        }, 'staff-directory.csv', ['Content-Type' => 'text/csv']);
    }

    public function exportInventory(): StreamedResponse
    {
        abort_unless(Auth::user()->hasPermission('inventory.view'), 403);
        $items = InventoryItem::with('category')->orderBy('name')->get();

        return response()->streamDownload(function () use ($items) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Code', 'Name', 'Category', 'Unit', 'On Hand', 'Reorder Level', 'Unit Cost']);
            foreach ($items as $it) {
                fputcsv($out, [$it->item_code, $it->name, $it->category->name, $it->unit, $it->quantity_on_hand, $it->reorder_level, $it->unit_cost]);
            }
            fclose($out);
        }, 'inventory-report.csv', ['Content-Type' => 'text/csv']);
    }

    public function exportDiscipline(): StreamedResponse
    {
        abort_unless(Auth::user()->hasPermission('discipline.view'), 403);
        $records = StudentDisciplinaryRecord::with('student.currentClass')->latest('incident_date')->get();

        return response()->streamDownload(function () use ($records) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Student ID', 'Student', 'Class', 'Severity', 'Category', 'Sanction', 'Status']);
            foreach ($records as $r) {
                fputcsv($out, [$r->incident_date->toDateString(), $r->student->student_id_number, $r->student->full_name, $r->student->currentClass->name, $r->severity, $r->category, $r->sanction, $r->status]);
            }
            fclose($out);
        }, 'disciplinary-report.csv', ['Content-Type' => 'text/csv']);
    }

    public function exportFinanceSummary(SettingService $settings): Response
    {
        abort_unless(Auth::user()->hasPermission('finance.view'), 403);
        $invoices = StudentInvoice::with(['student.currentClass'])->orderByDesc('balance')->get();

        $pdf = Pdf::loadView('reports.pdf-finance', [
            'invoices' => $invoices,
            'school' => $settings->school(),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('institutional-finance-summary.pdf');
    }
}
