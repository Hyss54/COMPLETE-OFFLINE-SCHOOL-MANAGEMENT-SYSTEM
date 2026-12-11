<?php

namespace App\Services\Student;

use App\Models\AcademicYear;
use App\Models\Guardian;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAdmission;
use App\Models\StudentClassHistory;
use App\Models\StudentDocument;
use App\Models\StudentEnrolment;
use App\Models\Term;
use App\Models\User;
use App\Services\Academic\NumberGeneratorService;
use App\Services\Security\AuditService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class AdmissionService
{
    public function __construct(
        private readonly NumberGeneratorService $numbers,
        private readonly AuditService $audit,
    ) {}

    public function submitApplication(array $data, array $documents = []): StudentAdmission
    {
        return DB::transaction(function () use ($data, $documents) {
            $preferredClass = SchoolClass::findOrFail($data['preferred_class_id']);

            $admission = StudentAdmission::create([
                'application_no' => $this->numbers->nextApplicationNumber(),
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'surname' => $data['surname'],
                'gender' => $data['gender'],
                'date_of_birth' => $data['date_of_birth'],
                'nationality' => $data['nationality'] ?? 'Ghanaian',
                'religion' => $data['religion'] ?? null,
                'residential_address' => $data['residential_address'],
                'gps_address' => $data['gps_address'] ?? null,
                'previous_school' => $data['previous_school'] ?? null,
                'preferred_level_id' => $preferredClass->educational_level_id,
                'preferred_class_id' => $preferredClass->id,
                'preferred_programme_id' => $data['preferred_programme_id'] ?? null,
                'boarding_preference' => $data['boarding_preference'] ?? 'day',
                'special_support_notes' => $data['special_support_notes'] ?? null,
                'guardian_payload' => $data['guardians'],
                'status' => 'submitted',
                'created_by' => Auth::id(),
            ]);

            foreach ($documents as $doc) {
                if (($doc['file'] ?? null) instanceof UploadedFile) {
                    $path = $doc['file']->store('student-documents', 'local');
                    StudentDocument::create([
                        'admission_id' => $admission->id,
                        'document_type' => $doc['type'] ?? 'Application Document',
                        'title' => $doc['title'] ?? $doc['file']->getClientOriginalName(),
                        'file_path' => $path,
                        'mime_type' => $doc['file']->getClientMimeType() ?? 'application/octet-stream',
                        'file_size' => $doc['file']->getSize() ?: 0,
                        'uploaded_by' => Auth::id(),
                    ]);
                }
            }

            $this->audit->log('admissions', 'submit', "Submitted admission application {$admission->application_no}", $admission);
            return $admission;
        });
    }

    public function recordAssessment(StudentAdmission $admission, array $data): StudentAdmission
    {
        $admission->update([
            'entrance_score' => $data['entrance_score'] ?? null,
            'entrance_notes' => $data['entrance_notes'] ?? null,
            'status' => $data['status'] ?? 'assessed',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'updated_by' => Auth::id(),
        ]);

        $this->audit->log('admissions', 'assess', "Recorded review/assessment for {$admission->application_no}", $admission);
        return $admission;
    }

    public function reject(StudentAdmission $admission, string $reason): StudentAdmission
    {
        if ($admission->status === 'enrolled') {
            throw new RuntimeException('Cannot reject an application that has already been enrolled.');
        }

        $admission->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'updated_by' => Auth::id(),
        ]);

        $this->audit->log('admissions', 'reject', "Rejected application {$admission->application_no}: {$reason}", $admission);
        return $admission;
    }

    public function approveAndEnroll(StudentAdmission $admission, array $placement): Student
    {
        return DB::transaction(function () use ($admission, $placement) {
            /** @var StudentAdmission $locked */
            $locked = StudentAdmission::whereKey($admission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'enrolled' && $locked->enrolled_student_id) {
                throw new RuntimeException('This application has already been enrolled.');
            }
            if ($locked->status === 'rejected') {
                throw new RuntimeException('Rejected applications cannot be enrolled.');
            }

            $class = SchoolClass::findOrFail($placement['class_id']);
            $academicYear = AcademicYear::findOrFail($placement['academic_year_id']);
            $term = Term::findOrFail($placement['term_id']);

            $studentIdNumber = $this->numbers->nextPermanentStudentId();
            $admissionNumber = $this->numbers->nextAdmissionNumber();

            $studentUserId = null;
            if (! empty($placement['create_student_account'])) {
                $studentUserId = $this->createPortalAccount(
                    username: strtolower(str_replace('-', '', $studentIdNumber)),
                    fullName: $locked->full_name,
                    roleSlug: 'student',
                    defaultPassword: $placement['portal_password'] ?? 'Student@2026!'
                );
            }

            $student = Student::create([
                'user_id' => $studentUserId,
                'student_id_number' => $studentIdNumber,
                'admission_number' => $admissionNumber,
                'first_name' => $locked->first_name,
                'middle_name' => $locked->middle_name,
                'surname' => $locked->surname,
                'gender' => $locked->gender,
                'date_of_birth' => $locked->date_of_birth,
                'nationality' => $locked->nationality,
                'religion' => $locked->religion,
                'residential_address' => $locked->residential_address,
                'gps_address' => $locked->gps_address,
                'previous_school' => $locked->previous_school,
                'admission_date' => $placement['admission_date'] ?? now()->toDateString(),
                'current_level_id' => $class->educational_level_id,
                'current_class_id' => $class->id,
                'current_stream_id' => $placement['stream_id'] ?? null,
                'current_programme_id' => $placement['programme_id'] ?? $locked->preferred_programme_id,
                'house_id' => $placement['house_id'] ?? null,
                'boarding_status' => $placement['boarding_status'] ?? $locked->boarding_preference,
                'qr_token' => (string) Str::uuid(),
                'status' => 'active',
                'special_support_notes' => $locked->special_support_notes,
                'created_by' => Auth::id(),
            ]);

            StudentEnrolment::create([
                'student_id' => $student->id,
                'academic_year_id' => $academicYear->id,
                'term_id' => $term->id,
                'class_id' => $class->id,
                'stream_id' => $student->current_stream_id,
                'programme_id' => $student->current_programme_id,
                'status' => 'enrolled',
                'enrolment_date' => $student->admission_date,
                'created_by' => Auth::id(),
            ]);

            StudentClassHistory::create([
                'student_id' => $student->id,
                'academic_year_id' => $academicYear->id,
                'class_id' => $class->id,
                'stream_id' => $student->current_stream_id,
                'programme_id' => $student->current_programme_id,
                'start_date' => $student->admission_date,
                'outcome' => 'current',
                'remarks' => "Initial admission ({$admissionNumber})",
                'recorded_by' => Auth::id(),
            ]);

            foreach ($locked->guardian_payload ?? [] as $idx => $gData) {
                $guardian = Guardian::firstOrCreate(
                    ['phone_primary' => $gData['phone_primary']],
                    [
                        'full_name' => $gData['full_name'],
                        'phone_secondary' => $gData['phone_secondary'] ?? null,
                        'email' => $gData['email'] ?? null,
                        'occupation' => $gData['occupation'] ?? null,
                        'residential_address' => $gData['residential_address'] ?? $locked->residential_address,
                        'created_by' => Auth::id(),
                    ]
                );

                if ($idx === 0 && ! empty($placement['create_guardian_account']) && ! $guardian->user_id) {
                    $guardianUserId = $this->createPortalAccount(
                        username: 'par_' . preg_replace('/[^0-9]/', '', $guardian->phone_primary),
                        fullName: $guardian->full_name,
                        roleSlug: 'parent',
                        defaultPassword: $placement['portal_password'] ?? 'Parent@2026!'
                    );
                    $guardian->update(['user_id' => $guardianUserId]);
                }

                $student->guardians()->syncWithoutDetaching([
                    $guardian->id => [
                        'relationship' => $gData['relationship'] ?? 'Parent',
                        'is_primary' => (bool) ($gData['is_primary'] ?? ($idx === 0)),
                        'is_emergency_contact' => (bool) ($gData['is_emergency_contact'] ?? true),
                        'is_authorized_pickup' => (bool) ($gData['is_authorized_pickup'] ?? true),
                        'receives_fee_notices' => (bool) ($gData['receives_fee_notices'] ?? ($idx === 0)),
                    ],
                ]);
            }

            // Link uploaded application documents directly to the permanent student record
            StudentDocument::where('admission_id', $locked->id)->update(['student_id' => $student->id]);

            $locked->update([
                'status' => 'enrolled',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'enrolled_student_id' => $student->id,
                'updated_by' => Auth::id(),
            ]);

            $this->audit->log(
                'admissions',
                'approve_and_enroll',
                "Approved {$locked->application_no} and enrolled student {$student->student_id_number}",
                $student
            );

            return $student;
        });
    }

    private function createPortalAccount(string $username, string $fullName, string $roleSlug, string $defaultPassword): int
    {
        $base = substr(preg_replace('/[^a-zA-Z0-9_]/', '', $username) ?: 'user', 0, 45);
        $candidate = $base;
        $i = 1;
        while (User::withTrashed()->where('username', $candidate)->exists()) {
            $candidate = $base . $i;
            $i++;
        }

        $user = User::create([
            'username' => $candidate,
            'full_name' => $fullName,
            'password' => $defaultPassword,
            'is_active' => true,
            'must_change_password' => true,
            'created_by' => Auth::id(),
        ]);

        $role = Role::where('slug', $roleSlug)->first();
        if ($role) {
            $user->roles()->attach($role->id, ['is_primary' => true, 'assigned_by' => Auth::id()]);
        }

        return $user->id;
    }
}
