<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AssessmentScheme;
use App\Models\Classroom;
use App\Models\ClassSubject;
use App\Models\EducationalLevel;
use App\Models\Examination;
use App\Models\ExaminationSubject;
use App\Models\GradingScale;
use App\Models\Period;
use App\Models\ReportCard;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\StaffPosition;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Subject;
use App\Models\TeacherSubjectAssignment;
use App\Models\Term;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase3AcademicManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function createStaffUser(string $roleSlug, string $username, string $staffIdNo): array
    {
        $user = User::factory()->create(['username' => $username]);
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $user->roles()->attach($role->id, ['is_primary' => true]);

        $pos = StaffPosition::firstOrFail();
        $staff = Staff::create([
            'user_id' => $user->id,
            'staff_id_number' => $staffIdNo,
            'first_name' => ucfirst($username),
            'surname' => 'Staff',
            'gender' => 'male',
            'phone' => '0244123456',
            'residential_address' => 'Accra',
            'staff_position_id' => $pos->id,
            'staff_category' => 'teaching',
            'employment_date' => '2025-09-01',
            'employment_status' => 'active',
        ]);

        return [$user, $staff];
    }

    private function createStudentInClass(SchoolClass $cls, string $idNo, string $firstName): Student
    {
        return Student::create([
            'student_id_number' => $idNo,
            'admission_number' => 'ADM-' . $idNo,
            'first_name' => $firstName,
            'surname' => 'Tester',
            'gender' => 'female',
            'date_of_birth' => '2013-04-10',
            'nationality' => 'Ghanaian',
            'residential_address' => 'Accra',
            'admission_date' => '2026-09-07',
            'current_level_id' => $cls->educational_level_id,
            'current_class_id' => $cls->id,
            'qr_token' => (string) Str::uuid(),
            'status' => 'active',
        ]);
    }

    public function test_timetable_conflict_detection_blocks_teacher_room_and_break_collisions(): void
    {
        [$adminHead] = $this->createStaffUser('asst_head_academic', 'acad_head', 'STF-001');
        [, $teacher1] = $this->createStaffUser('subject_teacher', 'tch1', 'STF-002');
        [, $teacher2] = $this->createStaffUser('subject_teacher', 'tch2', 'STF-003');
        $this->actingAs($adminHead);

        $year = AcademicYear::where('is_current', true)->firstOrFail();
        $term = Term::where('is_current', true)->firstOrFail();
        $jhs1 = SchoolClass::where('code', 'JHS1')->firstOrFail();
        $jhs2 = SchoolClass::where('code', 'JHS2')->firstOrFail();
        $math = Subject::where('code', 'MATH')->firstOrFail();
        $eng = Subject::where('code', 'ENG')->firstOrFail();
        $p1 = Period::where('period_number', 1)->firstOrFail();
        $breakPeriod = Period::where('is_break', true)->firstOrFail();
        $room1 = Classroom::firstOrFail();

        // Schedule JHS1 + Teacher 1 + Room 1 on Monday Period 1 -> succeeds
        $this->post('/academics/timetables/entries', [
            'academic_year_id' => $year->id,
            'term_id' => $term->id,
            'class_id' => $jhs1->id,
            'day_of_week' => 1,
            'period_id' => $p1->id,
            'subject_id' => $math->id,
            'teacher_id' => $teacher1->id,
            'classroom_id' => $room1->id,
        ])->assertSessionHasNoErrors();

        // Schedule JHS2 + Teacher 1 on same slot -> teacher conflict!
        $this->post('/academics/timetables/entries', [
            'academic_year_id' => $year->id,
            'term_id' => $term->id,
            'class_id' => $jhs2->id,
            'day_of_week' => 1,
            'period_id' => $p1->id,
            'subject_id' => $eng->id,
            'teacher_id' => $teacher1->id,
        ])->assertSessionHasErrors('timetable');

        // Schedule JHS2 + Teacher 2 + Room 1 on same slot -> classroom conflict!
        $this->post('/academics/timetables/entries', [
            'academic_year_id' => $year->id,
            'term_id' => $term->id,
            'class_id' => $jhs2->id,
            'day_of_week' => 1,
            'period_id' => $p1->id,
            'subject_id' => $eng->id,
            'teacher_id' => $teacher2->id,
            'classroom_id' => $room1->id,
        ])->assertSessionHasErrors('timetable');

        // Break period rejected
        $this->post('/academics/timetables/entries', [
            'academic_year_id' => $year->id,
            'term_id' => $term->id,
            'class_id' => $jhs2->id,
            'day_of_week' => 1,
            'period_id' => $breakPeriod->id,
            'subject_id' => $eng->id,
            'teacher_id' => $teacher2->id,
        ])->assertSessionHasErrors('timetable');
    }

    public function test_attendance_marking_percentage_and_audited_corrections(): void
    {
        [$classTeacher] = $this->createStaffUser('class_teacher', 'ct1', 'STF-010');
        [$acadHead] = $this->createStaffUser('asst_head_academic', 'acad1', 'STF-011');

        $year = AcademicYear::where('is_current', true)->firstOrFail();
        $term = Term::where('is_current', true)->firstOrFail();
        $p4 = SchoolClass::where('code', 'P4')->firstOrFail();
        $s1 = $this->createStudentInClass($p4, 'STU-ATT-1', 'Kofi');
        $s2 = $this->createStudentInClass($p4, 'STU-ATT-2', 'Ama');

        $this->actingAs($classTeacher);
        $this->post('/academics/attendance/mark', [
            'academic_year_id' => $year->id,
            'term_id' => $term->id,
            'class_id' => $p4->id,
            'attendance_date' => '2026-10-05',
            'statuses' => [$s1->id => 'present', $s2->id => 'absent'],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendance_sessions', [
            'class_id' => $p4->id,
            'total_present' => 1,
            'total_absent' => 1,
        ]);

        // Audited correction by authorized academic head
        $attRow = StudentAttendance::where('student_id', $s2->id)->firstOrFail();
        $this->actingAs($acadHead);
        $this->post("/academics/attendance/{$attRow->id}/correct", [
            'new_status' => 'late',
            'reason' => 'Arrived with parent note',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendance_corrections', [
            'student_attendance_id' => $attRow->id,
            'previous_status' => 'absent',
            'new_status' => 'late',
        ]);
        $this->assertSame('late', $attRow->fresh()->status);
    }

    public function test_exam_teacher_scoping_approval_lock_broadsheet_pdf_and_non_destructive_promotion(): void
    {
        [$examOfficer] = $this->createStaffUser('exam_officer', 'exo1', 'STF-020');
        [$acadHead] = $this->createStaffUser('asst_head_academic', 'ah1', 'STF-021');
        [$teacherUser, $teacherStaff] = $this->createStaffUser('subject_teacher', 'sub1', 'STF-022');

        $year = AcademicYear::where('is_current', true)->firstOrFail();
        $term = Term::where('is_current', true)->firstOrFail();
        $jhsLevel = EducationalLevel::where('code', 'JHS')->firstOrFail();
        $jhs1 = SchoolClass::where('code', 'JHS1')->firstOrFail();
        $jhs2 = SchoolClass::where('code', 'JHS2')->firstOrFail();
        $math = Subject::where('code', 'MATH')->firstOrFail();
        $eng = Subject::where('code', 'ENG')->firstOrFail();
        $scheme = AssessmentScheme::where('educational_level_id', $jhsLevel->id)->firstOrFail();
        $scale = GradingScale::where('educational_level_id', $jhsLevel->id)->firstOrFail();

        $st1 = $this->createStudentInClass($jhs1, 'STU-EX-1', 'Yaw');
        $st2 = $this->createStudentInClass($jhs1, 'STU-EX-2', 'Esi');

        // Link st1 to a student user account to verify unpublished lock
        $stUser = User::factory()->create(['username' => 'student_yaw', 'must_change_password' => false]);
        $stRole = Role::where('slug', 'student')->firstOrFail();
        $stUser->roles()->attach($stRole->id, ['is_primary' => true]);
        $st1->update(['user_id' => $stUser->id]);

        // Assign class subjects and assign teacher ONLY to Math
        ClassSubject::create(['class_id' => $jhs1->id, 'subject_id' => $math->id, 'academic_year_id' => $year->id]);
        ClassSubject::create(['class_id' => $jhs1->id, 'subject_id' => $eng->id, 'academic_year_id' => $year->id]);
        TeacherSubjectAssignment::create([
            'staff_id' => $teacherStaff->id,
            'academic_year_id' => $year->id,
            'class_id' => $jhs1->id,
            'subject_id' => $math->id,
        ]);

        // Exam officer creates examination
        $this->actingAs($examOfficer);
        $this->post('/academics/exams', [
            'academic_year_id' => $year->id,
            'term_id' => $term->id,
            'educational_level_id' => $jhsLevel->id,
            'assessment_scheme_id' => $scheme->id,
            'grading_scale_id' => $scale->id,
            'name' => 'JHS Term 1 Exam',
            'exam_type' => 'end_of_term',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-10',
        ])->assertSessionHasNoErrors();

        $exam = Examination::firstOrFail();
        $mathPaper = ExaminationSubject::where('examination_id', $exam->id)->where('class_id', $jhs1->id)->where('subject_id', $math->id)->firstOrFail();
        $engPaper = ExaminationSubject::where('examination_id', $exam->id)->where('class_id', $jhs1->id)->where('subject_id', $eng->id)->firstOrFail();

        // Teacher can enter Math marks, forbidden on English paper!
        $this->actingAs($teacherUser);
        $this->get("/academics/exam-subjects/{$engPaper->id}/marks")->assertForbidden();
        $this->post("/academics/exam-subjects/{$mathPaper->id}/marks", [
            'marks' => [
                $st1->id => ['ca_score' => 35, 'exam_score' => 52], // 87 -> Grade 1
                $st2->id => ['ca_score' => 28, 'exam_score' => 42], // 70 -> Grade 2
            ],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('student_marks', ['student_id' => $st1->id, 'total_score' => 87.00, 'grade_label' => '1', 'subject_position' => 1]);
        $this->assertDatabaseHas('student_marks', ['student_id' => $st2->id, 'total_score' => 70.00, 'grade_label' => '2', 'subject_position' => 2]);

        // Cannot publish before Academic Approval
        $this->actingAs($examOfficer);
        $this->post("/academics/exams/{$exam->id}/publish")->assertSessionHasErrors('exam');

        // Asst. Head Academic approves, then publish
        $this->actingAs($acadHead);
        $this->post("/academics/exams/{$exam->id}/approve", [
            'stage' => 'asst_head_academic',
            'decision' => 'approved',
            'comments' => 'Verified',
        ])->assertSessionHasNoErrors();

        $this->post("/academics/exams/{$exam->id}/publish")->assertSessionHasNoErrors();

        $card1 = ReportCard::where('examination_id', $exam->id)->where('student_id', $st1->id)->firstOrFail();
        $this->assertSame(1, $card1->class_position);

        // Broadsheet HTML, CSV, Report Card PDF, Transcript, and Student Published Results
        $this->get("/academics/exams/{$exam->id}/broadsheet")->assertOk();
        $this->get("/academics/exams/{$exam->id}/broadsheet?class_id={$jhs1->id}&export=csv")->assertOk();
        $pdfResp = $this->get("/academics/report-cards/{$card1->id}/pdf");
        $pdfResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('Content-Type'));
        $this->get("/academics/students/{$st1->id}/transcript")->assertOk()->assertSee('87.00');

        $this->actingAs($stUser);
        $this->get('/academics/my-results')->assertOk()->assertSee('JHS Term 1 Exam');

        // Non-destructive promotion into next academic year preserves JHS 1 marks & report cards
        $nextYear = AcademicYear::create([
            'name' => '2027/2028 Academic Year',
            'code' => '2027-2028',
            'start_date' => '2027-09-06',
            'end_date' => '2028-07-28',
            'is_current' => false,
            'status' => 'planned',
        ]);

        $this->actingAs($acadHead);
        $this->post('/academics/promotions/execute', [
            'from_class_id' => $jhs1->id,
            'from_year_id' => $year->id,
            'to_year_id' => $nextYear->id,
            'decisions' => [$st1->id => 'promoted', $st2->id => 'repeated'],
        ])->assertSessionHasNoErrors();

        $this->assertSame($jhs2->id, $st1->fresh()->current_class_id);
        $this->assertSame($jhs1->id, $st2->fresh()->current_class_id);
        $this->assertDatabaseHas('student_marks', ['student_id' => $st1->id, 'total_score' => 87.00]);
        $this->assertDatabaseHas('report_cards', ['student_id' => $st1->id, 'examination_id' => $exam->id]);
    }
}
