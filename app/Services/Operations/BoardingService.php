<?php

namespace App\Services\Operations;

use App\Models\BoardingAllocation;
use App\Models\DormitoryBed;
use App\Models\Student;
use App\Services\Security\AuditService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BoardingService
{
    public function __construct(private readonly AuditService $audit) {}

    public function allocateBed(Student $student, DormitoryBed $bed, int $academicYearId, int $termId): BoardingAllocation
    {
        return DB::transaction(function () use ($student, $bed, $academicYearId, $termId) {
            /** @var DormitoryBed $lockedBed */
            $lockedBed = DormitoryBed::whereKey($bed->id)->lockForUpdate()->firstOrFail();
            if ($lockedBed->status !== 'available') {
                throw new RuntimeException("Bed {$lockedBed->bed_code} is already {$lockedBed->status}.");
            }

            if (BoardingAllocation::where('student_id', $student->id)
                ->where('academic_year_id', $academicYearId)
                ->where('term_id', $termId)
                ->where('status', 'active')
                ->exists()) {
                throw new RuntimeException("{$student->full_name} already has an active bed allocation for this term.");
            }

            $lockedBed->update(['status' => 'occupied']);

            $allocation = BoardingAllocation::create([
                'student_id' => $student->id,
                'academic_year_id' => $academicYearId,
                'term_id' => $termId,
                'dormitory_bed_id' => $lockedBed->id,
                'allocated_by' => Auth::id(),
                'status' => 'active',
            ]);

            $student->update(['boarding_status' => 'boarding']);
            $this->audit->log('boarding', 'allocate_bed', "Allocated bed {$lockedBed->bed_code} to {$student->student_id_number}", $allocation);
            return $allocation;
        });
    }

    public function checkoutBed(BoardingAllocation $allocation): BoardingAllocation
    {
        return DB::transaction(function () use ($allocation) {
            $allocation->update(['status' => 'checked_out']);
            $allocation->bed->update(['status' => 'available']);
            $this->audit->log('boarding', 'checkout_bed', "Checked out bed allocation #{$allocation->id}", $allocation);
            return $allocation;
        });
    }
}
