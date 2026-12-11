<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\EducationalLevel;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FeeCategory;
use App\Models\FinancialAdjustment;
use App\Models\Guardian;
use App\Models\PaymentMethod;
use App\Models\PaymentReceipt;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Models\StudentPayment;
use App\Models\Term;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase4FinancialManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function userWithRole(string $slug, string $username): User
    {
        $user = User::factory()->create(['username' => $username, 'must_change_password' => false]);
        $role = Role::where('slug', $slug)->firstOrFail();
        $user->roles()->attach($role->id, ['is_primary' => true]);
        return $user;
    }

    private function createStudent(SchoolClass $cls, string $idNo, string $firstName): Student
    {
        return Student::create([
            'student_id_number' => $idNo,
            'admission_number' => 'ADM-' . $idNo,
            'first_name' => $firstName,
            'surname' => 'FinanceTest',
            'gender' => 'male',
            'date_of_birth' => '2013-06-15',
            'nationality' => 'Ghanaian',
            'residential_address' => 'Accra',
            'admission_date' => '2026-09-07',
            'current_level_id' => $cls->educational_level_id,
            'current_class_id' => $cls->id,
            'boarding_status' => 'day',
            'qr_token' => (string) Str::uuid(),
            'status' => 'active',
        ]);
    }

    public function test_billing_idempotent_partial_payment_receipt_pdf_and_bursar_reversal(): void
    {
        $accountant = $this->userWithRole('accountant', 'acct1');
        $bursar = $this->userWithRole('bursar', 'bursar1');

        $year = AcademicYear::where('is_current', true)->firstOrFail();
        $term = Term::where('is_current', true)->firstOrFail();
        $jhsLevel = EducationalLevel::where('code', 'JHS')->firstOrFail();
        $jhs1 = SchoolClass::where('code', 'JHS1')->firstOrFail();
        $tuition = FeeCategory::where('code', 'TUIT')->firstOrFail();
        $ict = FeeCategory::where('code', 'ICT')->firstOrFail();
        $cash = PaymentMethod::where('code', 'CASH')->firstOrFail();

        $st1 = $this->createStudent($jhs1, 'STU-FIN-1', 'Kojo');
        $st2 = $this->createStudent($jhs1, 'STU-FIN-2', 'Efua');

        $this->actingAs($accountant);

        // 1. Define JHS fee structures (1000 + 150 = 1150)
        $this->post('/finance/structures', [
            'academic_year_id' => $year->id,
            'term_id' => $term->id,
            'educational_level_id' => $jhsLevel->id,
            'boarding_status' => 'all',
            'fee_category_id' => $tuition->id,
            'amount' => 1000,
        ])->assertSessionHasNoErrors();
        $this->post('/finance/structures', [
            'academic_year_id' => $year->id,
            'term_id' => $term->id,
            'educational_level_id' => $jhsLevel->id,
            'boarding_status' => 'all',
            'fee_category_id' => $ict->id,
            'amount' => 150,
        ])->assertSessionHasNoErrors();

        // 2. Grant 50% discount to st1 (1150 * 50% = 575 net)
        $this->post('/finance/discounts', [
            'student_id' => $st1->id,
            'academic_year_id' => $year->id,
            'term_id' => $term->id,
            'discount_type' => 'percentage',
            'value' => 50,
            'reason' => 'Merit Scholarship',
        ])->assertSessionHasNoErrors();

        // 3. Bulk invoice generation (idempotent)
        $this->post('/finance/invoices/generate', [
            'academic_year_id' => $year->id,
            'term_id' => $term->id,
        ])->assertSessionHasNoErrors();

        $inv1 = StudentInvoice::where('student_id', $st1->id)->firstOrFail();
        $inv2 = StudentInvoice::where('student_id', $st2->id)->firstOrFail();
        $this->assertEquals(575.00, (float) $inv1->net_amount);
        $this->assertEquals(1150.00, (float) $inv2->net_amount);

        // 4. Partial payment with idempotency key
        $idemKey = (string) Str::uuid();
        $this->post("/finance/invoices/{$inv1->id}/pay", [
            'idempotency_key' => $idemKey,
            'payment_method_id' => $cash->id,
            'payment_date' => '2026-09-15',
            'amount' => 300,
        ])->assertSessionHasNoErrors();

        $inv1->refresh();
        $this->assertEquals(300.00, (float) $inv1->paid_amount);
        $this->assertEquals(275.00, (float) $inv1->balance);
        $this->assertSame('partial', $inv1->status);

        // Duplicate submission with SAME idempotency key must be blocked!
        $this->post("/finance/invoices/{$inv1->id}/pay", [
            'idempotency_key' => $idemKey,
            'payment_method_id' => $cash->id,
            'payment_date' => '2026-09-15',
            'amount' => 300,
        ])->assertSessionHasErrors('payment');
        $this->assertSame(1, StudentPayment::count());

        // Official receipt PDF & Student Statement PDF
        $receipt = PaymentReceipt::firstOrFail();
        $pdf = $this->get("/finance/receipts/{$receipt->id}/pdf");
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('Content-Type'));
        $stmtPdf = $this->get("/finance/students/{$st1->id}/statement/pdf");
        $stmtPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $stmtPdf->headers->get('Content-Type'));

        // 5. Reversal request: Accountant CANNOT approve adjustments (403); Bursar approves!
        $payment = StudentPayment::firstOrFail();
        $this->post('/finance/adjustments', [
            'student_invoice_id' => $inv1->id,
            'student_payment_id' => $payment->id,
            'adjustment_type' => 'reversal',
            'amount' => 300,
            'reason' => 'Wrong student account credited',
        ])->assertSessionHasNoErrors();

        $adj = FinancialAdjustment::firstOrFail();
        $this->post("/finance/adjustments/{$adj->id}/act", ['decision' => 'approved'])->assertForbidden();

        $this->actingAs($bursar);
        $this->post("/finance/adjustments/{$adj->id}/act", ['decision' => 'approved'])->assertSessionHasNoErrors();

        $this->assertSame('reversed', $payment->fresh()->status);
        $this->assertTrue($receipt->fresh()->is_void);
        $this->assertEquals(575.00, (float) $inv1->fresh()->balance);
        $this->assertDatabaseHas('cashbook_entries', ['entry_type' => 'adjustment', 'credit_amount' => 300.00]);

        // 6. Expense Voucher workflow + Reports & CSV
        $expCat = ExpenseCategory::firstOrFail();
        $this->actingAs($accountant);
        $this->post('/finance/expenses', [
            'expense_category_id' => $expCat->id,
            'expense_date' => '2026-09-16',
            'description' => 'Generator Diesel',
            'amount' => 450,
            'payment_method_id' => $cash->id,
        ])->assertSessionHasNoErrors();

        $exp = Expense::firstOrFail();
        $this->actingAs($bursar);
        $this->post("/finance/expenses/{$exp->id}/process", ['action' => 'approve'])->assertSessionHasNoErrors();

        $this->actingAs($accountant);
        $this->post("/finance/expenses/{$exp->id}/process", ['action' => 'pay'])->assertSessionHasNoErrors();
        $this->assertSame('paid', $exp->fresh()->status);
        $this->assertDatabaseHas('cashbook_entries', ['entry_type' => 'payment', 'credit_amount' => 450.00]);

        $this->get('/finance/reports')->assertOk();
        $this->get('/finance/reports?export=cashbook_csv')->assertOk();
        $this->get('/finance/reports?export=debtors_csv')->assertOk();
    }

    public function test_teachers_cannot_access_finance_and_parents_only_see_own_children_fees(): void
    {
        $teacher = $this->userWithRole('class_teacher', 'tch_fin');
        $this->actingAs($teacher);
        $this->get('/finance')->assertForbidden();
        $this->get('/finance/structures')->assertForbidden();
        $this->get('/finance/reports')->assertForbidden();
        $this->get('/dashboard')->assertOk()->assertDontSee('Fee Collections');

        // Parent scoping on invoices
        $accountant = $this->userWithRole('accountant', 'acct2');
        $year = AcademicYear::where('is_current', true)->firstOrFail();
        $term = Term::where('is_current', true)->firstOrFail();
        $jhsLevel = EducationalLevel::where('code', 'JHS')->firstOrFail();
        $jhs1 = SchoolClass::where('code', 'JHS1')->firstOrFail();
        $tuition = FeeCategory::where('code', 'TUIT')->firstOrFail();

        $stA = $this->createStudent($jhs1, 'STU-PF-1', 'ChildA');
        $stB = $this->createStudent($jhs1, 'STU-PF-2', 'ChildB');

        $parentUser = $this->userWithRole('parent', 'par_fin');
        $guardian = Guardian::create(['user_id' => $parentUser->id, 'full_name' => 'Parent A', 'phone_primary' => '0240009999']);
        $stA->guardians()->attach($guardian->id, ['relationship' => 'Mother', 'is_primary' => true]);

        $this->actingAs($accountant);
        $this->post('/finance/structures', [
            'academic_year_id' => $year->id,
            'term_id' => $term->id,
            'educational_level_id' => $jhsLevel->id,
            'boarding_status' => 'all',
            'fee_category_id' => $tuition->id,
            'amount' => 900,
        ]);
        $this->post('/finance/invoices/generate', ['academic_year_id' => $year->id, 'term_id' => $term->id]);

        $invA = StudentInvoice::where('student_id', $stA->id)->firstOrFail();
        $invB = StudentInvoice::where('student_id', $stB->id)->firstOrFail();

        $this->actingAs($parentUser);
        $this->get('/finance/my-fees')->assertOk()->assertSee($invA->invoice_no)->assertDontSee($invB->invoice_no);
        $this->get("/finance/invoices/{$invA->id}")->assertOk();
        $this->get("/finance/invoices/{$invB->id}")->assertForbidden();
    }
}
