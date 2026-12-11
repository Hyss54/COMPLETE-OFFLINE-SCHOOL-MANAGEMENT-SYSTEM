<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\CashbookEntry;
use App\Models\Discount;
use App\Models\EducationalLevel;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FeeCategory;
use App\Models\FeeStructure;
use App\Models\FinancialAdjustment;
use App\Models\PaymentMethod;
use App\Models\PaymentReceipt;
use App\Models\Programme;
use App\Models\Scholarship;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Models\StudentPayment;
use App\Models\Supplier;
use App\Models\Term;
use App\Services\Finance\FinanceService;
use App\Services\System\SettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class FinanceController extends Controller
{
    public function __construct(private readonly FinanceService $finance) {}

    public function index(Request $request): View
    {
        $activeYear = app()->bound('activeAcademicYear') ? app('activeAcademicYear') : AcademicYear::where('is_current', true)->first();
        $activeTerm = app()->bound('activeTerm') ? app('activeTerm') : Term::where('is_current', true)->first();

        $query = StudentInvoice::with(['student.currentClass', 'academicYear', 'term']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhereHas('student', fn ($sq) => $sq
                        ->where('student_id_number', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('surname', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($classId = $request->input('class_id')) {
            $query->whereHas('student', fn ($sq) => $sq->where('current_class_id', $classId));
        }

        $invoices = $query->latest()->paginate(20)->withQueryString();

        $summary = [
            'today_collections' => StudentPayment::where('status', 'completed')->whereDate('payment_date', now()->toDateString())->sum('amount'),
            'total_collections' => StudentPayment::where('status', 'completed')->sum('amount'),
            'outstanding_fees' => StudentInvoice::whereIn('status', ['unpaid', 'partial'])->sum('balance'),
            'pending_adjustments' => FinancialAdjustment::where('status', 'pending')->count(),
        ];

        return view('finance.index', [
            'invoices' => $invoices,
            'summary' => $summary,
            'classes' => SchoolClass::where('is_active', true)->orderBy('sequence_order')->get(),
            'levels' => EducationalLevel::where('is_active', true)->orderBy('sort_order')->get(),
            'activeYear' => $activeYear,
            'activeTerm' => $activeTerm,
        ]);
    }

    public function structures(): View
    {
        return view('finance.structures', [
            'categories' => FeeCategory::orderBy('name')->get(),
            'structures' => FeeStructure::with(['academicYear', 'term', 'educationalLevel', 'schoolClass', 'programme', 'feeCategory'])->latest()->get(),
            'academicYears' => AcademicYear::orderByDesc('start_date')->get(),
            'terms' => Term::orderBy('term_number')->get(),
            'levels' => EducationalLevel::where('is_active', true)->orderBy('sort_order')->get(),
            'classes' => SchoolClass::where('is_active', true)->orderBy('sequence_order')->get(),
            'programmes' => Programme::where('is_active', true)->get(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:30', 'unique:fee_categories,code'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_mandatory' => ['nullable', 'boolean'],
        ]);

        FeeCategory::create([
            ...$validated,
            'code' => strtoupper($validated['code']),
            'is_mandatory' => $request->boolean('is_mandatory', true),
        ]);

        return back()->with('success', 'Fee category added.');
    }

    public function storeStructure(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_id' => ['required', 'integer', 'exists:terms,id'],
            'educational_level_id' => ['required', 'integer', 'exists:educational_levels,id'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'programme_id' => ['nullable', 'integer', 'exists:programmes,id'],
            'boarding_status' => ['required', 'in:all,day,boarding'],
            'fee_category_id' => ['required', 'integer', 'exists:fee_categories,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'due_date' => ['nullable', 'date'],
        ]);

        FeeStructure::create([
            ...$validated,
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Fee structure item saved.');
    }

    public function generateInvoices(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_id' => ['required', 'integer', 'exists:terms,id'],
            'educational_level_id' => ['nullable', 'integer', 'exists:educational_levels,id'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
        ]);

        $count = $this->finance->generateBulkInvoices(
            (int) $validated['academic_year_id'],
            (int) $validated['term_id'],
            ! empty($validated['educational_level_id']) ? (int) $validated['educational_level_id'] : null,
            ! empty($validated['class_id']) ? (int) $validated['class_id'] : null
        );

        return back()->with('success', "Generated {$count} new student invoice(s).");
    }

    public function showInvoice(StudentInvoice $invoice): View
    {
        $this->authorizeInvoiceAccess($invoice);
        $invoice->load(['student.currentClass', 'student.currentLevel', 'academicYear', 'term', 'items.feeCategory', 'payments.paymentMethod', 'payments.receipt']);

        return view('finance.invoice', [
            'invoice' => $invoice,
            'paymentMethods' => PaymentMethod::where('is_active', true)->get(),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function recordPayment(Request $request, StudentInvoice $invoice): RedirectResponse
    {
        $validated = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'external_reference' => ['nullable', 'string', 'max:80'],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $payment = $this->finance->recordPayment($invoice, $validated);
            return redirect()->route('finance.receipt', $payment->receipt)
                ->with('success', "Payment recorded. Official Receipt {$payment->receipt->receipt_no} issued.");
        } catch (Throwable $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }
    }

    public function receipt(PaymentReceipt $receipt, SettingService $settings): View
    {
        $receipt->load(['payment.student.currentClass', 'payment.invoice', 'payment.paymentMethod', 'issuer']);
        $this->authorizeInvoiceAccess($receipt->payment->invoice);

        return view('finance.receipt', [
            'receipt' => $receipt,
            'school' => $settings->school(),
        ]);
    }

    public function receiptPdf(PaymentReceipt $receipt, SettingService $settings): Response
    {
        $receipt->load(['payment.student.currentClass', 'payment.invoice', 'payment.paymentMethod', 'issuer']);
        $this->authorizeInvoiceAccess($receipt->payment->invoice);
        $receipt->increment('print_count');

        $pdf = Pdf::loadView('finance.receipt-pdf', [
            'receipt' => $receipt,
            'school' => $settings->school(),
        ])->setPaper('a5', 'portrait');

        return $pdf->stream("receipt-{$receipt->receipt_no}.pdf");
    }

    public function studentStatement(Student $student): View
    {
        $this->authorizeStudentFinance($student);
        $student->load(['currentLevel', 'currentClass']);
        $invoices = StudentInvoice::with(['academicYear', 'term', 'payments.receipt'])
            ->where('student_id', $student->id)
            ->orderByDesc('issue_date')
            ->get();

        return view('finance.statement', compact('student', 'invoices'));
    }

    public function studentStatementPdf(Student $student, SettingService $settings): Response
    {
        $this->authorizeStudentFinance($student);
        $student->load(['currentLevel', 'currentClass']);
        $invoices = StudentInvoice::with(['academicYear', 'term', 'payments.receipt'])
            ->where('student_id', $student->id)
            ->orderByDesc('issue_date')
            ->get();

        $pdf = Pdf::loadView('finance.statement-pdf', [
            'student' => $student,
            'invoices' => $invoices,
            'school' => $settings->school(),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("fee-statement-{$student->student_id_number}.pdf");
    }

    public function discounts(): View
    {
        return view('finance.discounts', [
            'scholarships' => Scholarship::orderBy('name')->get(),
            'discounts' => Discount::with(['student', 'scholarship'])->latest()->paginate(20),
            'students' => Student::where('status', 'active')->orderBy('surname')->get(),
            'academicYears' => AcademicYear::orderByDesc('start_date')->get(),
            'terms' => Term::orderBy('term_number')->get(),
        ]);
    }

    public function storeScholarship(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:30', 'unique:scholarships,code'],
            'coverage_type' => ['required', 'in:percentage,fixed_amount'],
            'coverage_value' => ['required', 'numeric', 'min:0.01'],
            'sponsor_name' => ['nullable', 'string', 'max:150'],
        ]);

        Scholarship::create([...$validated, 'code' => strtoupper($validated['code'])]);
        return back()->with('success', 'Scholarship program created.');
    }

    public function storeDiscount(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_id' => ['required', 'integer', 'exists:terms,id'],
            'scholarship_id' => ['nullable', 'integer', 'exists:scholarships,id'],
            'discount_type' => ['required', 'in:percentage,fixed_amount'],
            'value' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        Discount::create([...$validated, 'status' => 'approved', 'approved_by' => Auth::id()]);
        return back()->with('success', 'Student scholarship/discount approved.');
    }

    public function adjustments(): View
    {
        return view('finance.adjustments', [
            'adjustments' => FinancialAdjustment::with(['invoice.student', 'payment.receipt', 'requester', 'approver'])->latest()->paginate(20),
        ]);
    }

    public function requestAdjustment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_invoice_id' => ['nullable', 'integer', 'exists:student_invoices,id'],
            'student_payment_id' => ['nullable', 'integer', 'exists:student_payments,id'],
            'adjustment_type' => ['required', 'in:reversal,write_off,credit_note,debit_note'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $this->finance->requestAdjustment($validated);
        return back()->with('success', 'Financial adjustment submitted for Bursar/Supervisor approval.');
    }

    public function actOnAdjustment(Request $request, FinancialAdjustment $adjustment): RedirectResponse
    {
        $validated = $request->validate(['decision' => ['required', 'in:approved,rejected']]);

        try {
            $this->finance->actOnAdjustment($adjustment, $validated['decision']);
            return back()->with('success', "Financial adjustment {$validated['decision']}.");
        } catch (Throwable $e) {
            return back()->withErrors(['adjustment' => $e->getMessage()]);
        }
    }

    public function expenses(): View
    {
        return view('finance.expenses', [
            'expenses' => Expense::with(['category', 'supplier', 'paymentMethod', 'requester', 'approver'])->latest()->paginate(20),
            'categories' => ExpenseCategory::where('is_active', true)->orderBy('name')->get(),
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'paymentMethods' => PaymentMethod::where('is_active', true)->get(),
        ]);
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'expense_date' => ['required', 'date'],
            'description' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'supporting_doc' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ]);

        $this->finance->createExpense(collect($validated)->except('supporting_doc')->all(), $request->file('supporting_doc'));
        return back()->with('success', 'Expense voucher submitted for authorization.');
    }

    public function processExpense(Request $request, Expense $expense): RedirectResponse
    {
        $validated = $request->validate(['action' => ['required', 'in:approve,reject,pay']]);
        if (in_array($validated['action'], ['approve', 'reject'], true) && ! Auth::user()->hasPermission('finance.approve_adjustments')) {
            abort(403, 'Authorization required to approve or reject expense vouchers.');
        }

        $this->finance->processExpense($expense, $validated['action']);
        return back()->with('success', 'Expense voucher updated.');
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'tin_number' => ['nullable', 'string', 'max:40'],
        ]);

        Supplier::create($validated);
        return back()->with('success', 'Supplier added.');
    }

    public function reports(Request $request): View|StreamedResponse
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());

        $collections = StudentPayment::with(['student.currentClass', 'paymentMethod', 'receipt'])
            ->where('status', 'completed')
            ->whereBetween('payment_date', [$from, $to])
            ->orderByDesc('payment_date')
            ->get();

        $debtors = StudentInvoice::with(['student.currentClass'])
            ->whereIn('status', ['unpaid', 'partial'])
            ->where('balance', '>', 0)
            ->orderByDesc('balance')
            ->get();

        $cashbook = CashbookEntry::with('paymentMethod')
            ->whereBetween('entry_date', [$from, $to])
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->get();

        $totalIncome = (float) $collections->sum('amount');
        $totalExpense = (float) Expense::where('status', 'paid')->whereBetween('expense_date', [$from, $to])->sum('amount');

        if ($request->input('export') === 'cashbook_csv') {
            return response()->streamDownload(function () use ($cashbook) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Date', 'Type', 'Reference', 'Description', 'Method', 'Debit (In)', 'Credit (Out)']);
                foreach ($cashbook as $c) {
                    fputcsv($out, [$c->entry_date->toDateString(), $c->entry_type, $c->reference_no, $c->description, $c->paymentMethod->name, $c->debit_amount, $c->credit_amount]);
                }
                fclose($out);
            }, "cashbook-{$from}-to-{$to}.csv", ['Content-Type' => 'text/csv']);
        }

        if ($request->input('export') === 'debtors_csv') {
            return response()->streamDownload(function () use ($debtors) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Invoice No', 'Student ID', 'Student Name', 'Class', 'Net Amount', 'Paid', 'Balance']);
                foreach ($debtors as $d) {
                    fputcsv($out, [$d->invoice_no, $d->student->student_id_number, $d->student->full_name, $d->student->currentClass->name, $d->net_amount, $d->paid_amount, $d->balance]);
                }
                fclose($out);
            }, "outstanding-debtors.csv", ['Content-Type' => 'text/csv']);
        }

        return view('finance.reports', compact('from', 'to', 'collections', 'debtors', 'cashbook', 'totalIncome', 'totalExpense'));
    }

    public function myFees(): View
    {
        $user = Auth::user();
        $studentIds = collect();
        if ($user->studentProfile) {
            $studentIds->push($user->studentProfile->id);
        }
        if ($user->guardianProfile) {
            $studentIds = $studentIds->merge($user->guardianProfile->students()->pluck('students.id'));
        }

        $invoices = StudentInvoice::with(['student', 'academicYear', 'term', 'payments.receipt'])
            ->whereIn('student_id', $studentIds->unique())
            ->latest('issue_date')
            ->get();

        return view('finance.my-fees', compact('invoices'));
    }

    private function authorizeInvoiceAccess(StudentInvoice $invoice): void
    {
        $user = Auth::user();
        if ($user->hasPermission('finance.view')) {
            return;
        }
        $this->authorizeStudentFinance($invoice->student);
    }

    private function authorizeStudentFinance(Student $student): void
    {
        $user = Auth::user();
        if ($user->hasPermission('finance.view')) {
            return;
        }
        if ($user->studentProfile && $student->id === $user->studentProfile->id) {
            return;
        }
        if ($user->guardianProfile && $user->guardianProfile->students()->where('students.id', $student->id)->exists()) {
            return;
        }
        abort(403, 'Access Denied: Unauthorized financial record access.');
    }
}
