<?php

namespace App\Services\Student;

use App\Models\AcademicYear;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAward;
use App\Models\StudentClassHistory;
use App\Models\StudentDocument;
use App\Models\StudentEmergencyContact;
use App\Models\StudentEnrolment;
use App\Models\StudentTransfer;
use App\Models\StudentWithdrawal;
use App\Models\Term;
use App\Services\Academic\NumberGeneratorService;
use App\Services\Security\AuditService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class StudentService
{
    public function __construct(
        private readonly NumberGeneratorService $numbers,
        private readonly AuditService $audit,
    ) {}

    public function registerDirectly(array $data, ?UploadedFile $photo = null): Student
    {
        return DB::transaction(function () use ($data, $photo) {
            $class = SchoolClass::findOrFail($data['current_class_id']);
            $year = AcademicYear::findOrFail($data['academic_year_id']);
            $term = Term::findOrFail($data['term_id']);

            $photoPath = $photo ? $photo->store('student-photos', 'local') : null;

            $student = Student::create([
                'student_id_number' => $this->numbers->nextPermanentStudentId(),
                'admission_number' => $this->numbers->nextAdmissionNumber(),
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
                'admission_date' => $data['admission_date'] ?? now()->toDateString(),
                'current_level_id' => $class->educational_level_id,
                'current_class_id' => $class->id,
                'current_stream_id' => $data['current_stream_id'] ?? null,
                'current_programme_id' => $data['current_programme_id'] ?? null,
                'house_id' => $data['house_id'] ?? null,
                'boarding_status' => $data['boarding_status'] ?? 'day',
                'photo_path' => $photoPath,
                'qr_token' => (string) Str::uuid(),
                'status' => 'active',
                'special_support_notes' => $data['special_support_notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            StudentEnrolment::create([
                'student_id' => $student->id,
                'academic_year_id' => $year->id,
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
                'academic_year_id' => $year->id,
                'class_id' => $class->id,
                'stream_id' => $student->current_stream_id,
                'programme_id' => $student->current_programme_id,
                'start_date' => $student->admission_date,
                'outcome' => 'current',
                'remarks' => 'Direct registration',
                'recorded_by' => Auth::id(),
            ]);

            if (! empty($data['guardian_name']) && ! empty($data['guardian_phone'])) {
                $guardian = Guardian::firstOrCreate(
                    ['phone_primary' => $data['guardian_phone']],
                    [
                        'full_name' => $data['guardian_name'],
                        'email' => $data['guardian_email'] ?? null,
                        'occupation' => $data['guardian_occupation'] ?? null,
                        'residential_address' => $data['residential_address'],
                        'created_by' => Auth::id(),
                    ]
                );
                $student->guardians()->attach($guardian->id, [
                    'relationship' => $data['guardian_relationship'] ?? 'Parent',
                    'is_primary' => true,
                    'is_emergency_contact' => true,
                    'is_authorized_pickup' => true,
                    'receives_fee_notices' => true,
                ]);
            }

            $this->audit->log('students', 'create', "Registered student {$student->student_id_number}", $student);
            return $student;
        });
    }

    public function updateBiodata(Student $student, array $data, ?UploadedFile $photo = null): Student
    {
        $old = $student->only(['first_name', 'surname', 'current_class_id', 'boarding_status', 'status']);

        if ($photo) {
            $data['photo_path'] = $photo->store('student-photos', 'local');
        }

        if (! empty($data['current_class_id'])) {
            $cls = SchoolClass::findOrFail($data['current_class_id']);
            $data['current_level_id'] = $cls->educational_level_id;
        }

        $data['updated_by'] = Auth::id();
        $student->update($data);

        $this->audit->log('students', 'update', "Updated biodata for {$student->student_id_number}", $student, $old, $student->only(['first_name', 'surname', 'current_class_id', 'boarding_status', 'status']));
        return $student;
    }

    public function attachGuardian(Student $student, array $data): Guardian
    {
        $guardian = Guardian::firstOrCreate(
            ['phone_primary' => $data['phone_primary']],
            [
                'full_name' => $data['full_name'],
                'phone_secondary' => $data['phone_secondary'] ?? null,
                'email' => $data['email'] ?? null,
                'occupation' => $data['occupation'] ?? null,
                'residential_address' => $data['residential_address'] ?? $student->residential_address,
                'national_id' => $data['national_id'] ?? null,
                'created_by' => Auth::id(),
            ]
        );

        $student->guardians()->syncWithoutDetaching([
            $guardian->id => [
                'relationship' => $data['relationship'],
                'is_primary' => (bool) ($data['is_primary'] ?? false),
                'is_emergency_contact' => (bool) ($data['is_emergency_contact'] ?? true),
                'is_authorized_pickup' => (bool) ($data['is_authorized_pickup'] ?? true),
                'receives_fee_notices' => (bool) ($data['receives_fee_notices'] ?? true),
            ],
        ]);

        $this->audit->log('students', 'attach_guardian', "Linked guardian {$guardian->full_name} to {$student->student_id_number}", $student);
        return $guardian;
    }

    public function addEmergencyContact(Student $student, array $data): StudentEmergencyContact
    {
        return StudentEmergencyContact::create([
            'student_id' => $student->id,
            ...$data,
        ]);
    }

    public function uploadDocument(Student $student, string $type, string $title, UploadedFile $file): StudentDocument
    {
        $path = $file->store('student-documents', 'local');

        $doc = StudentDocument::create([
            'student_id' => $student->id,
            'document_type' => $type,
            'title' => $title,
            'file_path' => $path,
            'mime_type' => $file->getClientMimeType() ?? 'application/octet-stream',
            'file_size' => $file->getSize() ?: 0,
            'uploaded_by' => Auth::id(),
        ]);

        $this->audit->log('students', 'upload_document', "Uploaded {$type} for {$student->student_id_number}", $student);
        return $doc;
    }

    public function processTransfer(Student $student, array $data): StudentTransfer
    {
        return DB::transaction(function () use ($student, $data) {
            $transfer = StudentTransfer::create([
                'student_id' => $student->id,
                'transfer_type' => $data['transfer_type'],
                'from_class_id' => $student->current_class_id,
                'to_class_id' => $data['to_class_id'] ?? null,
                'to_stream_id' => $data['to_stream_id'] ?? null,
                'external_school_name' => $data['external_school_name'] ?? null,
                'transfer_date' => $data['transfer_date'],
                'reason' => $data['reason'],
                'clearance_status' => 'cleared',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'created_by' => Auth::id(),
            ]);

            if ($data['transfer_type'] === 'internal_class' && ! empty($data['to_class_id'])) {
                $targetClass = SchoolClass::findOrFail($data['to_class_id']);
                $student->classHistory()->where('outcome', 'current')->update([
                    'end_date' => $data['transfer_date'],
                    'outcome' => 'transferred',
                    'remarks' => 'Internal class transfer',
                ]);
                $student->update([
                    'current_level_id' => $targetClass->educational_level_id,
                    'current_class_id' => $targetClass->id,
                    'current_stream_id' => $data['to_stream_id'] ?? null,
                    'updated_by' => Auth::id(),
                ]);
                $activeYear = app()->bound('activeAcademicYear') ? app('activeAcademicYear') : AcademicYear::where('is_current', true)->first();
                if ($activeYear) {
                    StudentClassHistory::create([
                        'student_id' => $student->id,
                        'academic_year_id' => $activeYear->id,
                        'class_id' => $targetClass->id,
                        'stream_id' => $data['to_stream_id'] ?? null,
                        'programme_id' => $student->current_programme_id,
                        'start_date' => $data['transfer_date'],
                        'outcome' => 'current',
                        'remarks' => 'Internal transfer placement',
                        'recorded_by' => Auth::id(),
                    ]);
                }
            } elseif ($data['transfer_type'] === 'external_out') {
                $student->update(['status' => 'transferred', 'updated_by' => Auth::id()]);
                $student->classHistory()->where('outcome', 'current')->update([
                    'end_date' => $data['transfer_date'],
                    'outcome' => 'transferred',
                    'remarks' => "Transferred to {$data['external_school_name']}",
                ]);
            }

            $this->audit->log('students', 'transfer', "Processed {$data['transfer_type']} transfer for {$student->student_id_number}", $student);
            return $transfer;
        });
    }

    public function initiateWithdrawal(Student $student, array $data): StudentWithdrawal
    {
        $withdrawal = StudentWithdrawal::create([
            'student_id' => $student->id,
            'requested_by' => Auth::id(),
            'withdrawal_date' => $data['withdrawal_date'],
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);

        $this->audit->log('students', 'withdrawal_request', "Initiated withdrawal for {$student->student_id_number}", $student);
        return $withdrawal;
    }

    public function approveWithdrawal(StudentWithdrawal $withdrawal, bool $academicCleared, bool $financeCleared): StudentWithdrawal
    {
        return DB::transaction(function () use ($withdrawal, $academicCleared, $financeCleared) {
            if (! $academicCleared || ! $financeCleared) {
                throw new RuntimeException('Both Academic Clearance and Financial Clearance are required before final withdrawal approval.');
            }

            $withdrawal->update([
                'academic_cleared' => true,
                'academic_cleared_by' => Auth::id(),
                'finance_cleared' => true,
                'finance_cleared_by' => Auth::id(),
                'status' => 'approved',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            $student = $withdrawal->student;
            $student->update(['status' => 'withdrawn', 'updated_by' => Auth::id()]);
            $student->classHistory()->where('outcome', 'current')->update([
                'end_date' => $withdrawal->withdrawal_date,
                'outcome' => 'withdrawn',
                'remarks' => 'Approved withdrawal',
            ]);

            $this->audit->log('students', 'withdrawal_approved', "Approved withdrawal for {$student->student_id_number}", $student);
            return $withdrawal;
        });
    }

    public function recordAward(Student $student, array $data): StudentAward
    {
        $award = StudentAward::create([
            'student_id' => $student->id,
            ...$data,
            'recorded_by' => Auth::id(),
        ]);

        $this->audit->log('students', 'award', "Recorded award '{$award->title}' for {$student->student_id_number}", $student);
        return $award;
    }
}
