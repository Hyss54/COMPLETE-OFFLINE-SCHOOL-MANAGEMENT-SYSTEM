<?php

namespace App\Services\Academic;

use App\Models\Period;
use App\Models\Timetable;
use App\Models\TimetableEntry;
use App\Services\Security\AuditService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TimetableService
{
    public function __construct(private readonly AuditService $audit) {}

    public function addEntry(Timetable $timetable, array $data): TimetableEntry
    {
        return DB::transaction(function () use ($timetable, $data) {
            $period = Period::findOrFail($data['period_id']);
            if ($period->is_break) {
                throw new RuntimeException("Cannot schedule a subject during '{$period->name}' (break period).");
            }

            $periodsToBook = [$period];
            if (! empty($data['is_double_period'])) {
                $nextPeriod = Period::where('period_number', '>', $period->period_number)
                    ->where('is_break', false)
                    ->orderBy('period_number')
                    ->first();

                if (! $nextPeriod) {
                    throw new RuntimeException('No consecutive instructional period available for a double period.');
                }
                $periodsToBook[] = $nextPeriod;
            }

            $createdFirst = null;
            foreach ($periodsToBook as $index => $targetPeriod) {
                $this->assertNoConflicts(
                    $timetable,
                    (int) $data['day_of_week'],
                    $targetPeriod->id,
                    (int) $data['teacher_id'],
                    ! empty($data['classroom_id']) ? (int) $data['classroom_id'] : null,
                    $targetPeriod->name
                );

                $entry = TimetableEntry::create([
                    'timetable_id' => $timetable->id,
                    'day_of_week' => $data['day_of_week'],
                    'period_id' => $targetPeriod->id,
                    'subject_id' => $data['subject_id'],
                    'teacher_id' => $data['teacher_id'],
                    'classroom_id' => $data['classroom_id'] ?? null,
                    'is_double_period' => ! empty($data['is_double_period']),
                ]);

                if ($index === 0) {
                    $createdFirst = $entry;
                }
            }

            $this->audit->log('academics', 'timetable_add', "Added timetable slot to {$timetable->title}", $timetable);
            return $createdFirst;
        });
    }

    private function assertNoConflicts(
        Timetable $timetable,
        int $dayOfWeek,
        int $periodId,
        int $teacherId,
        ?int $classroomId,
        string $periodLabel
    ): void {
        $classBusy = TimetableEntry::where('timetable_id', $timetable->id)
            ->where('day_of_week', $dayOfWeek)
            ->where('period_id', $periodId)
            ->exists();

        if ($classBusy) {
            throw new RuntimeException("Class conflict: {$timetable->title} already has a lesson on day {$dayOfWeek} ({$periodLabel}).");
        }

        $teacherConflict = TimetableEntry::with('timetable.schoolClass')
            ->where('day_of_week', $dayOfWeek)
            ->where('period_id', $periodId)
            ->where('teacher_id', $teacherId)
            ->whereHas('timetable', fn ($q) => $q
                ->where('academic_year_id', $timetable->academic_year_id)
                ->where('term_id', $timetable->term_id)
                ->where('status', 'active'))
            ->first();

        if ($teacherConflict) {
            $otherClass = $teacherConflict->timetable->schoolClass->name ?? 'another class';
            throw new RuntimeException("Teacher conflict: Selected teacher is already assigned to {$otherClass} on day {$dayOfWeek} ({$periodLabel}).");
        }

        if ($classroomId !== null) {
            $roomConflict = TimetableEntry::with(['timetable.schoolClass', 'classroom'])
                ->where('day_of_week', $dayOfWeek)
                ->where('period_id', $periodId)
                ->where('classroom_id', $classroomId)
                ->whereHas('timetable', fn ($q) => $q
                    ->where('academic_year_id', $timetable->academic_year_id)
                    ->where('term_id', $timetable->term_id)
                    ->where('status', 'active'))
                ->first();

            if ($roomConflict) {
                $roomName = $roomConflict->classroom->name ?? 'Classroom';
                $otherClass = $roomConflict->timetable->schoolClass->name ?? 'another class';
                throw new RuntimeException("Classroom conflict: {$roomName} is already booked for {$otherClass} on day {$dayOfWeek} ({$periodLabel}).");
            }
        }
    }
}
