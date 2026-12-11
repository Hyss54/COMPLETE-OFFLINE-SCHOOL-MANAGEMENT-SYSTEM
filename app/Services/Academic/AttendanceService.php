<?php

namespace App\Services\Academic;

use App\Models\AttendanceCorrection;
use App\Models\AttendanceSession;
use App\Models\StudentAttendance;
use App\Services\Security\AuditService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function __construct(private readonly AuditService $audit) {}

    public function markClassAttendance(array $meta, array $statuses, array $remarks = []): AttendanceSession
    {
        return DB::transaction(function () use ($meta, $statuses, $remarks) {
            $session = AttendanceSession::updateOrCreate(
                [
                    'class_id' => $meta['class_id'],
                    'stream_id' => $meta['stream_id'] ?? null,
                    'attendance_date' => $meta['attendance_date'],
                ],
                [
                    'academic_year_id' => $meta['academic_year_id'],
                    'term_id' => $meta['term_id'],
                    'marked_by' => Auth::id(),
                ]
            );

            $presentCount = 0;
            $absentCount = 0;

            foreach ($statuses as $studentId => $status) {
                StudentAttendance::updateOrCreate(
                    [
                        'attendance_session_id' => $session->id,
                        'student_id' => $studentId,
                    ],
                    [
                        'attendance_date' => $meta['attendance_date'],
                        'status' => $status,
                        'remarks' => $remarks[$studentId] ?? null,
                        'marked_by' => Auth::id(),
                    ]
                );

                if (in_array($status, ['present', 'late'], true)) {
                    $presentCount++;
                } elseif ($status === 'absent') {
                    $absentCount++;
                }
            }

            $session->update([
                'total_present' => $presentCount,
                'total_absent' => $absentCount,
            ]);

            $this->audit->log('attendance', 'mark_class', "Marked attendance for class #{$meta['class_id']} on {$meta['attendance_date']}", $session);
            return $session;
        });
    }

    public function correctAttendance(StudentAttendance $record, string $newStatus, string $reason): AttendanceCorrection
    {
        return DB::transaction(function () use ($record, $newStatus, $reason) {
            $previous = $record->status;

            $correction = AttendanceCorrection::create([
                'student_attendance_id' => $record->id,
                'previous_status' => $previous,
                'new_status' => $newStatus,
                'reason' => $reason,
                'corrected_by' => Auth::id(),
                'approved_by' => Auth::id(),
                'created_at' => now(),
            ]);

            $record->update(['status' => $newStatus]);

            // Recalculate session totals
            $session = $record->session;
            $session->update([
                'total_present' => $session->entries()->whereIn('status', ['present', 'late'])->count(),
                'total_absent' => $session->entries()->where('status', 'absent')->count(),
            ]);

            $this->audit->log('attendance', 'correct', "Corrected student #{$record->student_id} attendance from {$previous} to {$newStatus}", $record);
            return $correction;
        });
    }

    /**
     * Calculate attendance percentage for a student within an academic year/term.
     *
     * @return array{total_days: int, present_days: int, absent_days: int, percentage: float}
     */
    public function studentSummary(int $studentId, int $academicYearId, ?int $termId = null): array
    {
        $query = StudentAttendance::where('student_id', $studentId)
            ->whereHas('session', function ($q) use ($academicYearId, $termId) {
                $q->where('academic_year_id', $academicYearId);
                if ($termId !== null) {
                    $q->where('term_id', $termId);
                }
            });

        $total = (clone $query)->count();
        $present = (clone $query)->whereIn('status', ['present', 'late'])->count();
        $absent = (clone $query)->where('status', 'absent')->count();

        return [
            'total_days' => $total,
            'present_days' => $present,
            'absent_days' => $absent,
            'percentage' => $total > 0 ? round(($present / $total) * 100, 1) : 100.0,
        ];
    }
}
