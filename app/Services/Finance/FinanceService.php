<?php

namespace App\Services\Finance;

use App\Models\CashbookEntry;
use App\Models\Discount;
use App\Models\Expense;
use App\Models\FeeStructure;
use App\Models\FinancialAdjustment;
use App\Models\InvoiceItem;
use App\Models\PaymentMethod;
use App\Models\PaymentReceipt;
use App\Models\Student;
use App\Models\StudentCredit;
use App\Models\StudentInvoice;
use App\Models\StudentPayment;
use App\Services\Security\AuditService;
use App\Services\System\SettingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class FinanceService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly SettingService $settings,
    ) {}

    public function generateBulkInvoices(int $academicYearId, int $termId, ?int $levelId = null, ?int $classId = null): int
    {
        $students = Student::where('status', 'active')
            ->when($levelId, fn ($q) => $q->where('current_level_id', $levelId))
            ->when($classId, fn ($q) => $q->where('current_class_id', $classId))
            ->get();

        $created = 0;
        foreach ($students as $student) {
            if (StudentInvoice::where('student_id', $student->id)->where('academic_year_id', $academicYearId)->where('term_id', $termId)->exists()) {
                continue;
            }
            if ($this->generateInvoiceForStudent($student, $academicYearId, $termId) !== null) {
                $created++;
            }
        }

        if ($created > 0) {
            $this->audit->log('finance', 'bulk_invoice', "Generated {$created} term invoices for year #{$academicYearId}, term #{$termId}");
        }

        return $created;
    }

    public function generateInvoiceForStudent(Student $student, int $academicYearId, int $termId): ?StudentInvoice
    {
        return DB::transaction(function () use ($student, $academicYearId, $termId) {
            if (StudentInvoice::where('student_id', $student->id)->where('academic_year_id', $academicYearId)->where('term_id', $termId)->exists()) {
                return null;
            }

            $structures = FeeStructure::with('feeCategory')
                ->where('academic_year_id', $academicYearId)
                ->where('term_id', $termId)
                ->where('educational_level_id', $student->current_level_id)
                ->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('class_id')->orWhere('class_id', $student->current_class_id))
                ->where(fn ($q) => $q->whereNull('programme_id')->orWhere('programme_id', $student->current_programme_id))
                ->whereIn('boarding_status', ['all', $student->boarding_status])
                ->get();

            if ($structures->isEmpty()) {
                return null;
            }

            $gross = round((float) $structures->sum('amount'), 2);
            $discountAmount = $this->calculateApprovedDiscounts($student->id, $academicYearId, $termId, $gross);
            $net = max(0.0, round($gross - $discountAmount, 2));

            $invoice = StudentInvoice::create([
                'invoice_no' => $this->nextNumber('INV', StudentInvoice::class, 'invoice_no'),
                'student_id' => $student->id,
                'academic_year_id' => $academicYearId,
                'term_id' => $termId,
                'issue_date' => now()->toDateString(),
                'due_date' => $structures->min('due_date'),
                'gross_amount' => $gross,
                'discount_amount' => $discountAmount,
                'net_amount' => $net,
                'paid_amount' => 0.00,
                'balance' => $net,
                'status' => $net == 0.0 ? 'paid' : 'unpaid',
                'created_by' => Auth::id(),
            ]);

            foreach ($structures as $fs) {
                InvoiceItem::create([
                    'student_invoice_id' => $invoice->id,
                    'fee_category_id' => $fs->fee_category_id,
                    'description' => $fs->feeCategory->name,
                    'amount' => $fs->amount,
                ]);
            }

            return $invoice;
        });
    }

    public function recordPayment(StudentInvoice $invoice, array $data): StudentPayment
    {
        return DB::transaction(function () use ($invoice, $data) {
            $idempotencyKey = (string) ($data['idempotency_key'] ?? Str::uuid());

            if (StudentPayment::where('idempotency_key', $idempotencyKey)->exists()) {
                throw new RuntimeException('Duplicate payment submission detected (idempotency check). Receipt already issued.');
            }

            /** @var StudentInvoice $lockedInvoice */
            $lockedInvoice = StudentInvoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($lockedInvoice->status === 'void') {
                throw new RuntimeException('Cannot record payment against a voided invoice.');
            }

            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw new RuntimeException('Payment amount must be greater than zero.');
            }

            $method = PaymentMethod::findOrFail($data['payment_method_id']);
            if ($method->requires_reference && empty($data['external_reference'])) {
                throw new RuntimeException("Payment method '{$method->name}' requires a transaction/cheque reference.");
            }

            $txRef = 'TXN-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
            $payment = StudentPayment::create([
                'transaction_ref' => $txRef,
                'idempotency_key' => $idempotencyKey,
                'student_id' => $lockedInvoice->student_id,
                'student_invoice_id' => $lockedInvoice->id,
                'payment_method_id' => $method->id,
                'external_reference' => $data['external_reference'] ?? null,
                'payment_date' => $data['payment_date'],
                'amount' => $amount,
                'status' => 'completed',
                'received_by' => Auth::id(),
                'notes' => $data['notes'] ?? null,
            ]);

            $receiptPrefix = trim((string) $this->settings->get('receipt_no_prefix', 'RCP'));
            $receipt = PaymentReceipt::create([
                'receipt_no' => $this->nextNumber($receiptPrefix, PaymentReceipt::class, 'receipt_no'),
                'student_payment_id' => $payment->id,
                'issued_at' => now(),
                'issued_by' => Auth::id(),
                'created_at' => now(),
            ]);

            $newPaid = round((float) $lockedInvoice->paid_amount + $amount, 2);
            $overpayment = max(0.0, round($newPaid - (float) $lockedInvoice->net_amount, 2));
            if ($overpayment > 0) {
                StudentCredit::create([
                    'student_id' => $lockedInvoice->student_id,
                    'source_payment_id' => $payment->id,
                    'amount' => $overpayment,
                    'remaining_amount' => $overpayment,
                    'notes' => "Overpayment credit from receipt {$receipt->receipt_no}",
                ]);
            }

            $balance = max(0.0, round((float) $lockedInvoice->net_amount - $newPaid, 2));
            $status = $balance == 0.0 ? 'paid' : ($newPaid > 0 ? 'partial' : 'unpaid');

            $lockedInvoice->update([
                'paid_amount' => $newPaid,
                'balance' => $balance,
                'status' => $status,
            ]);

            CashbookEntry::create([
                'entry_date' => $payment->payment_date,
                'entry_type' => 'receipt',
                'reference_no' => $receipt->receipt_no,
                'source_type' => StudentPayment::class,
                'source_id' => $payment->id,
                'description' => "Fee payment ({$lockedInvoice->invoice_no}) - {$lockedInvoice->student->student_id_number}",
                'debit_amount' => $amount,
                'credit_amount' => 0.00,
                'payment_method_id' => $method->id,
                'recorded_by' => Auth::id(),
                'created_at' => now(),
            ]);

            $this->audit->log('finance', 'collect_fee', "Recorded payment {$receipt->receipt_no} ({$amount}) for invoice {$lockedInvoice->invoice_no}", $payment);
            return $payment;
        });
    }

    public function requestAdjustment(array $data): FinancialAdjustment
    {
        $adj = FinancialAdjustment::create([
            ...$data,
            'requested_by' => Auth::id(),
            'status' => 'pending',
        ]);

        $this->audit->log('finance', 'request_adjustment', "Requested {$adj->adjustment_type} adjustment of {$adj->amount}", $adj);
        return $adj;
    }

    public function actOnAdjustment(FinancialAdjustment $adjustment, string $decision): FinancialAdjustment
    {
        return DB::transaction(function () use ($adjustment, $decision) {
            /** @var FinancialAdjustment $locked */
            $locked = FinancialAdjustment::whereKey($adjustment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                throw new RuntimeException('This financial adjustment has already been processed.');
            }

            if ($decision === 'rejected') {
                $locked->update([
                    'status' => 'rejected',
                    'approved_by' => Auth::id(),
                    'approved_at' => now(),
                ]);
                $this->audit->log('finance', 'reject_adjustment', "Rejected adjustment #{$locked->id}", $locked);
                return $locked;
            }

            if ($locked->adjustment_type === 'reversal' && $locked->student_payment_id) {
                $payment = StudentPayment::lockForUpdate()->findOrFail($locked->student_payment_id);
                if ($payment->status === 'reversed') {
                    throw new RuntimeException('Payment has already been reversed.');
                }

                $payment->update(['status' => 'reversed']);
                if ($payment->receipt) {
                    $payment->receipt->update([
                        'is_void' => true,
                        'void_reason' => $locked->reason,
                    ]);
                }

                $invoice = StudentInvoice::lockForUpdate()->findOrFail($payment->student_invoice_id);
                $newPaid = max(0.0, round((float) $invoice->paid_amount - (float) $payment->amount, 2));
                $newBal = max(0.0, round((float) $invoice->net_amount - $newPaid, 2));
                $invoice->update([
                    'paid_amount' => $newPaid,
                    'balance' => $newBal,
                    'status' => $newPaid == 0.0 ? 'unpaid' : ($newBal > 0 ? 'partial' : 'paid'),
                ]);

                CashbookEntry::create([
                    'entry_date' => now()->toDateString(),
                    'entry_type' => 'adjustment',
                    'reference_no' => $payment->receipt?->receipt_no ?? $payment->transaction_ref,
                    'source_type' => FinancialAdjustment::class,
                    'source_id' => $locked->id,
                    'description' => "Authorized reversal of {$payment->transaction_ref}: {$locked->reason}",
                    'debit_amount' => 0.00,
                    'credit_amount' => $payment->amount,
                    'payment_method_id' => $payment->payment_method_id,
                    'recorded_by' => Auth::id(),
                    'created_at' => now(),
                ]);
            } elseif ($locked->student_invoice_id) {
                $invoice = StudentInvoice::lockForUpdate()->findOrFail($locked->student_invoice_id);
                if (in_array($locked->adjustment_type, ['write_off', 'credit_note'], true)) {
                    $newDiscount = round((float) $invoice->discount_amount + (float) $locked->amount, 2);
                    $newNet = max(0.0, round((float) $invoice->gross_amount - $newDiscount, 2));
                    $newBal = max(0.0, round($newNet - (float) $invoice->paid_amount, 2));
                    $invoice->update([
                        'discount_amount' => $newDiscount,
                        'net_amount' => $newNet,
                        'balance' => $newBal,
                        'status' => $newBal == 0.0 ? 'paid' : ((float) $invoice->paid_amount > 0 ? 'partial' : 'unpaid'),
                    ]);
                } elseif ($locked->adjustment_type === 'debit_note') {
                    $newGross = round((float) $invoice->gross_amount + (float) $locked->amount, 2);
                    $newNet = max(0.0, round($newGross - (float) $invoice->discount_amount, 2));
                    $newBal = max(0.0, round($newNet - (float) $invoice->paid_amount, 2));
                    $invoice->update([
                        'gross_amount' => $newGross,
                        'net_amount' => $newNet,
                        'balance' => $newBal,
                        'status' => $newBal == 0.0 ? 'paid' : ((float) $invoice->paid_amount > 0 ? 'partial' : 'unpaid'),
                    ]);
                }
            }

            $locked->update([
                'status' => 'approved',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            $this->audit->log('finance', 'approve_adjustment', "Approved {$locked->adjustment_type} adjustment #{$locked->id}", $locked);
            return $locked;
        });
    }

    public function createExpense(array $data, ?UploadedFile $supportingDoc = null): Expense
    {
        $docPath = $supportingDoc ? $supportingDoc->store('expense-vouchers', 'local') : null;

        $expense = Expense::create([
            'voucher_no' => $this->nextNumber('EXP', Expense::class, 'voucher_no'),
            ...$data,
            'supporting_doc_path' => $docPath,
            'requested_by' => Auth::id(),
            'status' => 'pending',
        ]);

        $this->audit->log('finance', 'create_expense', "Submitted expense voucher {$expense->voucher_no} ({$expense->amount})", $expense);
        return $expense;
    }

    public function processExpense(Expense $expense, string $action): Expense
    {
        return DB::transaction(function () use ($expense, $action) {
            /** @var Expense $locked */
            $locked = Expense::whereKey($expense->id)->lockForUpdate()->firstOrFail();

            if ($action === 'approve' && $locked->status === 'pending') {
                $locked->update(['status' => 'approved', 'approved_by' => Auth::id()]);
            } elseif ($action === 'reject' && $locked->status === 'pending') {
                $locked->update(['status' => 'rejected', 'approved_by' => Auth::id()]);
            } elseif ($action === 'pay' && $locked->status === 'approved') {
                $locked->update(['status' => 'paid', 'paid_at' => now()]);
                CashbookEntry::create([
                    'entry_date' => $locked->expense_date,
                    'entry_type' => 'payment',
                    'reference_no' => $locked->voucher_no,
                    'source_type' => Expense::class,
                    'source_id' => $locked->id,
                    'description' => "Expense payment: {$locked->description}",
                    'debit_amount' => 0.00,
                    'credit_amount' => $locked->amount,
                    'payment_method_id' => $locked->payment_method_id,
                    'recorded_by' => Auth::id(),
                    'created_at' => now(),
                ]);
            }

            $this->audit->log('finance', "expense_{$action}", "Expense {$locked->voucher_no} -> {$locked->status}", $locked);
            return $locked;
        });
    }

    private function calculateApprovedDiscounts(int $studentId, int $yearId, int $termId, float $gross): float
    {
        $discounts = Discount::where('student_id', $studentId)
            ->where('academic_year_id', $yearId)
            ->where('term_id', $termId)
            ->where('status', 'approved')
            ->get();

        $total = 0.0;
        foreach ($discounts as $d) {
            $total += $d->discount_type === 'percentage'
                ? round($gross * ((float) $d->value / 100), 2)
                : (float) $d->value;
        }

        return min($gross, round($total, 2));
    }

    private function nextNumber(string $prefixCode, string $modelClass, string $column): string
    {
        $year = now()->format('Y');
        $prefix = "{$prefixCode}-{$year}-";
        $latest = $modelClass::where($column, 'like', "{$prefix}%")->orderByDesc('id')->value($column);
        $seq = $latest ? ((int) substr($latest, strrpos($latest, '-') + 1)) + 1 : 1;

        return $prefix . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }
}
