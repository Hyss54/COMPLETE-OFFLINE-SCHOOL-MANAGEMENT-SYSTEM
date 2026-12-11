<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAdmission;
use App\Models\StudentWithdrawal;
use App\Models\Term;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase2StudentAdministrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function userWithRole(string $slug, string $username): User
    {
        $user = User::factory()->create(['username' => $username]);
        $role = Role::where('slug', $slug)->firstOrFail();
        $user->roles()->attach($role->id, ['is_primary' => true]);
        return $user;
    }

    public function test_full_admission_to_permanent_student_workflow_and_duplicate_guard(): void
    {
        Storage::fake('local');
        $officer = $this->userWithRole('admissions_officer', 'adm_officer');
        $this->actingAs($officer);

        $jhs1 = SchoolClass::where('code', 'JHS1')->firstOrFail();
        $year = AcademicYear::where('is_current', true)->firstOrFail();
        $term = Term::where('is_current', true)->firstOrFail();

        // 1. Submit admission application with 2 guardians and private document
        $this->post('/admissions', [
            'first_name' => 'Kwame',
            'surname' => 'Boateng',
            'gender' => 'male',
            'date_of_birth' => '2014-05-12',
            'nationality' => 'Ghanaian',
            'residential_address' => 'East Legon, Accra',
            'preferred_class_id' => $jhs1->id,
            'boarding_preference' => 'day',
            'guardians' => [
                [
                    'full_name' => 'Ama Boateng',
                    'relationship' => 'Mother',
                    'phone_primary' => '0244000111',
                    'is_authorized_pickup' => '1',
                ],
                [
                    'full_name' => 'Kofi Boateng',
                    'relationship' => 'Father',
                    'phone_primary' => '0244000222',
                    'is_authorized_pickup' => '1',
                ],
            ],
            'document_type' => 'Birth Certificate',
            'document_file' => UploadedFile::fake()->create('birth_cert.pdf', 120, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $admission = StudentAdmission::firstOrFail();
        $this->assertSame('submitted', $admission->status);
        $this->assertCount(1, $admission->documents);

        // 2. Record entrance assessment
        $this->post("/admissions/{$admission->id}/assess", [
            'entrance_score' => 84.5,
            'entrance_notes' => 'Strong mathematics and English',
            'status' => 'assessed',
        ])->assertSessionHasNoErrors();

        // 3. Approve & Enroll (with student + guardian portal accounts)
        $this->post("/admissions/{$admission->id}/approve-enroll", [
            'class_id' => $jhs1->id,
            'boarding_status' => 'day',
            'academic_year_id' => $year->id,
            'term_id' => $term->id,
            'admission_date' => '2026-09-10',
            'create_student_account' => '1',
            'create_guardian_account' => '1',
        ])->assertSessionHasNoErrors();

        $admission->refresh();
        $this->assertSame('enrolled', $admission->status);
        $student = $admission->enrolledStudent;
        $this->assertNotNull($student);
        $this->assertStringStartsWith('EIA-STU-', $student->student_id_number);
        $this->assertStringStartsWith('ADM-', $student->admission_number);
        $this->assertCount(2, $student->guardians);
        $this->assertNotNull($student->user_id);

        // 4. Duplicate enrollment attempt must be blocked without creating a second student
        $this->post("/admissions/{$admission->id}/approve-enroll", [
            'class_id' => $jhs1->id,
            'boarding_status' => 'day',
            'academic_year_id' => $year->id,
            'term_id' => $term->id,
            'admission_date' => '2026-09-10',
        ])->assertSessionHasErrors('admission');
        $this->assertSame(1, Student::count());

        // 5. Printable Admission Form PDF
        $pdfResp = $this->get("/admissions/{$admission->id}/pdf");
        $pdfResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('Content-Type'));
    }

    public function test_registrar_student_id_card_pdf_qr_lookup_transfer_and_withdrawal_clearance(): void
    {
        Storage::fake('local');
        $registrar = $this->userWithRole('registrar', 'reg1');
        $this->actingAs($registrar);

        $p5 = SchoolClass::where('code', 'P5')->firstOrFail();
        $p6 = SchoolClass::where('code', 'P6')->firstOrFail();
        $year = AcademicYear::where('is_current', true)->firstOrFail();
        $term = Term::where('is_current', true)->firstOrFail();

        $this->post('/students', [
            'first_name' => 'Abena',
            'surname' => 'Mensah',
            'gender' => 'female',
            'date_of_birth' => '2015-03-20',
            'nationality' => 'Ghanaian',
            'residential_address' => 'Kumasi',
            'admission_date' => '2026-09-08',
            'current_class_id' => $p5->id,
            'boarding_status' => 'boarding',
            'academic_year_id' => $year->id,
            'term_id' => $term->id,
            'guardian_name' => 'Akua Mensah',
            'guardian_relationship' => 'Mother',
            'guardian_phone' => '0201112223',
        ])->assertSessionHasNoErrors();

        $student = Student::firstOrFail();

        // ID Card HTML & PDF & QR Lookup
        $this->get("/students/{$student->id}/id-card")->assertOk()->assertSee($student->student_id_number);
        $cardPdf = $this->get("/students/{$student->id}/id-card-pdf");
        $cardPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $cardPdf->headers->get('Content-Type'));
        $this->get("/students/qr/{$student->qr_token}")->assertOk()->assertSee('Abena Mensah');

        // Internal class transfer preserves previous history
        $this->post("/students/{$student->id}/transfers", [
            'transfer_type' => 'internal_class',
            'to_class_id' => $p6->id,
            'transfer_date' => '2026-10-01',
            'reason' => 'Accelerated placement',
        ])->assertSessionHasNoErrors();

        $student->refresh();
        $this->assertSame($p6->id, $student->current_class_id);
        $this->assertSame(2, $student->classHistory()->count());

        // Withdrawal clearance rule: cannot approve without both clearances
        $this->post("/students/{$student->id}/withdrawals", [
            'withdrawal_date' => '2026-12-01',
            'reason' => 'Family relocation',
        ])->assertSessionHasNoErrors();

        $withdrawal = StudentWithdrawal::firstOrFail();
        $this->post("/students/withdrawals/{$withdrawal->id}/approve", [
            'academic_cleared' => '1',
            'finance_cleared' => '0',
        ])->assertSessionHasErrors('withdrawal');
        $this->assertSame('active', $student->fresh()->status);

        $this->post("/students/withdrawals/{$withdrawal->id}/approve", [
            'academic_cleared' => '1',
            'finance_cleared' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame('withdrawn', $student->fresh()->status);
    }

    public function test_parent_and_student_roles_are_strictly_scoped_to_own_records(): void
    {
        $officer = $this->userWithRole('admissions_officer', 'adm2');
        $jhs1 = SchoolClass::where('code', 'JHS1')->firstOrFail();
        $year = AcademicYear::where('is_current', true)->firstOrFail();
        $term = Term::where('is_current', true)->firstOrFail();

        $this->actingAs($officer);

        // Enroll Student A with portal accounts
        $this->post('/admissions', [
            'first_name' => 'Student',
            'surname' => 'Alpha',
            'gender' => 'male',
            'date_of_birth' => '2013-01-10',
            'nationality' => 'Ghanaian',
            'residential_address' => 'Accra',
            'preferred_class_id' => $jhs1->id,
            'boarding_preference' => 'day',
            'guardians' => [['full_name' => 'Parent Alpha', 'relationship' => 'Father', 'phone_primary' => '0550001111']],
        ]);
        $admA = StudentAdmission::latest('id')->firstOrFail();
        $this->post("/admissions/{$admA->id}/approve-enroll", [
            'class_id' => $jhs1->id,
            'boarding_status' => 'day',
            'academic_year_id' => $year->id,
            'term_id' => $term->id,
            'admission_date' => '2026-09-07',
            'create_student_account' => '1',
            'create_guardian_account' => '1',
        ]);
        $studentA = $admA->fresh()->enrolledStudent;

        // Enroll Student B
        $this->post('/admissions', [
            'first_name' => 'Student',
            'surname' => 'Beta',
            'gender' => 'female',
            'date_of_birth' => '2013-02-15',
            'nationality' => 'Ghanaian',
            'residential_address' => 'Tema',
            'preferred_class_id' => $jhs1->id,
            'boarding_preference' => 'day',
            'guardians' => [['full_name' => 'Parent Beta', 'relationship' => 'Mother', 'phone_primary' => '0550002222']],
        ]);
        $admB = StudentAdmission::latest('id')->firstOrFail();
        $this->post("/admissions/{$admB->id}/approve-enroll", [
            'class_id' => $jhs1->id,
            'boarding_status' => 'day',
            'academic_year_id' => $year->id,
            'term_id' => $term->id,
            'admission_date' => '2026-09-07',
        ]);
        $studentB = $admB->fresh()->enrolledStudent;

        // Parent Alpha must change initial password first, then can view Student A and is forbidden on Student B
        $parentUser = $studentA->guardians()->first()->user;
        $this->actingAs($parentUser);
        $this->get('/my-children')->assertRedirect('/force-password-change');
        $this->post('/force-password-change', [
            'password' => 'ParentPass123!',
            'password_confirmation' => 'ParentPass123!',
        ])->assertRedirect('/dashboard');
        $this->get('/my-children')->assertOk()->assertSee('Student Alpha');
        $this->get("/students/{$studentA->id}")->assertOk();
        $this->get("/students/{$studentB->id}")->assertForbidden();
        $this->get('/students')->assertForbidden();

        // Student Alpha must change initial password first, then can view own profile and is forbidden on Student B
        $studentUser = $studentA->user;
        $this->actingAs($studentUser);
        $this->post('/force-password-change', [
            'password' => 'StudentPass123!',
            'password_confirmation' => 'StudentPass123!',
        ])->assertRedirect('/dashboard');
        $this->get('/my-student-profile')->assertOk()->assertSee('Student Alpha');
        $this->get("/students/{$studentB->id}")->assertForbidden();
        $this->get('/students')->assertForbidden();

        // Storekeeper cannot view students or admissions
        $storekeeper = $this->userWithRole('storekeeper', 'store1');
        $this->actingAs($storekeeper);
        $this->get('/students')->assertForbidden();
        $this->get('/admissions')->assertForbidden();
    }
}
