<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\BookBorrowing;
use App\Models\BookCopy;
use App\Models\Dormitory;
use App\Models\DormitoryBed;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\LibraryBook;
use App\Models\LibraryCategory;
use App\Models\Role;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\StaffPosition;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase5OperationsTest extends TestCase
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

    private function createStudent(string $idNo, string $firstName): Student
    {
        $jhs1 = SchoolClass::where('code', 'JHS1')->firstOrFail();
        return Student::create([
            'student_id_number' => $idNo,
            'admission_number' => 'ADM-' . $idNo,
            'first_name' => $firstName,
            'surname' => 'Ops',
            'gender' => 'male',
            'date_of_birth' => '2013-02-10',
            'nationality' => 'Ghanaian',
            'residential_address' => 'Accra',
            'admission_date' => '2026-09-07',
            'current_level_id' => $jhs1->educational_level_id,
            'current_class_id' => $jhs1->id,
            'qr_token' => (string) Str::uuid(),
            'status' => 'active',
        ]);
    }

    public function test_hr_staff_registration_leave_and_restricted_payroll(): void
    {
        $hr = $this->userWithRole('hr_officer', 'hr1');
        $teacher = $this->userWithRole('class_teacher', 'ct_hr');
        $pos = StaffPosition::where('code', 'CLS_TCH')->firstOrFail();
        $leaveType = LeaveType::firstOrFail();

        $this->actingAs($hr);
        $this->post('/hr/staff', [
            'first_name' => 'Daniel',
            'surname' => 'Osei',
            'gender' => 'male',
            'phone' => '0244888999',
            'residential_address' => 'Tema',
            'staff_position_id' => $pos->id,
            'staff_category' => 'teaching',
            'employment_date' => '2026-09-01',
        ])->assertSessionHasNoErrors();

        $staff = Staff::firstOrFail();
        $this->assertStringStartsWith('EIA-STF-', $staff->staff_id_number);

        $this->post('/hr/leave', [
            'staff_id' => $staff->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-05',
            'days_requested' => 5,
            'reason' => 'Family event',
        ])->assertSessionHasNoErrors();

        $leave = LeaveApplication::firstOrFail();
        $this->post("/hr/leave/{$leave->id}/act", ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame('on_leave', $staff->fresh()->employment_status);

        $this->post('/hr/payroll', [
            'staff_id' => $staff->id,
            'pay_month' => 11,
            'pay_year' => 2026,
            'basic_salary' => 4000,
            'allowances' => 500,
            'deductions' => 250,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payroll_records', ['staff_id' => $staff->id, 'net_salary' => 4250.00]);

        // Class teacher cannot access HR or Payroll
        $this->actingAs($teacher);
        $this->get('/hr')->assertForbidden();
        $this->post('/hr/payroll', ['staff_id' => $staff->id])->assertForbidden();
    }

    public function test_library_circulation_copy_locking_and_overdue_fine(): void
    {
        $librarian = $this->userWithRole('librarian', 'lib1');
        $cat = LibraryCategory::firstOrFail();
        $student = $this->createStudent('STU-LIB-1', 'Yaw');

        $this->actingAs($librarian);
        $this->post('/library/books', [
            'library_category_id' => $cat->id,
            'title' => 'Core Mathematics SHS',
            'author' => 'NaCCA',
            'total_copies' => 2,
        ])->assertSessionHasNoErrors();

        $book = LibraryBook::firstOrFail();
        $copy1 = BookCopy::where('library_book_id', $book->id)->firstOrFail();

        // Checkout copy1
        $this->post('/library/checkout', [
            'book_copy_id' => $copy1->id,
            'borrower_type' => 'student',
            'borrower_id' => $student->id,
            'due_date' => now()->addDays(7)->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, $book->fresh()->available_copies);

        // Cannot borrow same copy while already borrowed
        $this->post('/library/checkout', [
            'book_copy_id' => $copy1->id,
            'borrower_type' => 'student',
            'borrower_id' => $student->id,
            'due_date' => now()->addDays(7)->toDateString(),
        ])->assertSessionHasErrors('library');

        // Force overdue date to verify automatic fine calculation on return
        $borrowing = BookBorrowing::firstOrFail();
        $borrowing->update(['due_date' => now()->subDays(3)->toDateString()]);

        $this->post("/library/borrowings/{$borrowing->id}/return", [
            'condition_on_return' => 'good',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, $book->fresh()->available_copies);
        $this->assertDatabaseHas('library_fines', ['book_borrowing_id' => $borrowing->id, 'amount' => 6.00, 'status' => 'unpaid']);
    }

    public function test_inventory_stock_guard_boarding_bed_lock_and_medical_isolation(): void
    {
        $storekeeper = $this->userWithRole('storekeeper', 'store_ops');
        $invCat = InventoryCategory::where('item_type', 'consumable')->firstOrFail();

        $this->actingAs($storekeeper);
        $this->post('/inventory/items', [
            'inventory_category_id' => $invCat->id,
            'item_code' => 'A4-PAPER',
            'name' => 'A4 Printing Paper',
            'unit' => 'Reams',
            'quantity_on_hand' => 0,
            'reorder_level' => 10,
            'unit_cost' => 65,
        ])->assertSessionHasNoErrors();

        $item = InventoryItem::firstOrFail();
        $this->post('/inventory/receive', ['inventory_item_id' => $item->id, 'quantity' => 15, 'unit_cost' => 65])->assertSessionHasNoErrors();
        $this->post('/inventory/issue', ['inventory_item_id' => $item->id, 'quantity' => 8, 'issue_date' => '2026-10-01'])->assertSessionHasNoErrors();
        $this->assertEquals(7.00, (float) $item->fresh()->quantity_on_hand);

        // Cannot issue more than available stock (7)
        $this->post('/inventory/issue', ['inventory_item_id' => $item->id, 'quantity' => 12, 'issue_date' => '2026-10-02'])
            ->assertSessionHasErrors('inventory');
        $this->assertEquals(7.00, (float) $item->fresh()->quantity_on_hand);

        // Boarding bed locking + toggleable module
        $admin = User::where('username', 'superadmin')->firstOrFail();
        $year = AcademicYear::where('is_current', true)->firstOrFail();
        $term = Term::where('is_current', true)->firstOrFail();
        $st1 = $this->createStudent('STU-BRD-1', 'Kofi');
        $st2 = $this->createStudent('STU-BRD-2', 'Kwaku');

        $this->actingAs($admin);
        $this->post('/boarding/dormitories', ['name' => 'Unity Dorm', 'gender' => 'male', 'capacity' => 20])->assertSessionHasNoErrors();
        $dorm = Dormitory::firstOrFail();
        $this->post('/boarding/rooms', ['dormitory_id' => $dorm->id, 'room_number' => 'D1', 'capacity' => 2])->assertSessionHasNoErrors();
        $bed1 = DormitoryBed::firstOrFail();

        $this->post('/boarding/allocate', [
            'student_id' => $st1->id,
            'dormitory_bed_id' => $bed1->id,
            'academic_year_id' => $year->id,
            'term_id' => $term->id,
        ])->assertSessionHasNoErrors();

        // Bed 1 cannot be double-allocated to st2
        $this->post('/boarding/allocate', [
            'student_id' => $st2->id,
            'dormitory_bed_id' => $bed1->id,
            'academic_year_id' => $year->id,
            'term_id' => $term->id,
        ])->assertSessionHasErrors('boarding');

        // Disabling boarding module blocks access
        School::firstOrFail()->update(['boarding_enabled' => false]);
        app(\App\Services\System\SettingService::class)->clearCache();
        $this->get('/boarding')->assertForbidden();

        // Restricted Medical Isolation: Nurse allowed, Teacher/Accountant/Registrar blocked (403)
        $nurse = $this->userWithRole('school_nurse', 'nurse1');
        $this->actingAs($nurse);
        $this->post('/welfare/medical', [
            'student_id' => $st1->id,
            'record_type' => 'baseline_profile',
            'blood_group' => 'O+',
            'allergies' => 'Peanuts',
            'visit_date' => '2026-09-12',
        ])->assertSessionHasNoErrors();
        $this->get('/welfare/medical')->assertOk()->assertSee('Peanuts');

        foreach (['class_teacher', 'accountant', 'registrar', 'librarian'] as $roleSlug) {
            $other = $this->userWithRole($roleSlug, "usr_{$roleSlug}");
            $this->actingAs($other);
            $this->get('/welfare/medical')->assertForbidden();
        }
    }
}
