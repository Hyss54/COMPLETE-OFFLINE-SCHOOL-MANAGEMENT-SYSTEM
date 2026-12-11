<?php

namespace App\Services\Academic;

use App\Models\AcademicYear;
use App\Models\PromotionRule;
use App\Models\ReportCard;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentClassHistory;
use App\Models\StudentEnrolment;
use App\Models\StudentMark;
use App\Models\StudentPromotion;
use App\Models\Term;
use App\Services\Security\AuditService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PromotionService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly AttendanceService $attendance,
    ) {}

    /**
     * Generate automated promotion recommendations for all active students in a class.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function recommendationsForClass(SchoolClass $fromClass, int $fromYearId): Collection
    {
        $rule = PromotionRule::where('educational_level_id', $fromClass->educational_level_id)
            ->where('is_active', true)
            ->first();

        $students = Student::where('current_class_id', $fromClass->id)
            ->where('status', 'active')
            ->orderBy('surname')
            ->get();

        return $students->map(function (Student $student) use ($fromClass, $fromYearId, $rule) {
            $cards = ReportCard::where('student_id', $student->id)
                ->whereHas('examination', fn ($q) => $q->where('academic_year_id', $fromYearId))
                ->get();

            $avg = $cards->count() > 0 ? round((float) $cards->avg('average_score'), 2) : 0.0;
            $att = $this->attendance->studentSummary($student->id, $fromYearId);

            $failedSubjects = StudentMark::where('student_id', $student->id)
                ->whereHas('examination', fn ($q) => $q->where('academic_year_id', $fromYearId))
                ->where('total_score', '<', 50)
                ->count();

            $recommended = 'promoted';
            if ($fromClass->is_terminal_class) {
                $recommended = 'graduated';
            } elseif ($rule && $rule->auto_recommend) {
                if ($avg < (float) $rule->min_average_score && $cards->count() > 0) {
                    $recommended = 'repeated';
                } elseif ($att['percentage'] < (float) $rule->min_attendance_percent) {
                    $recommended = 'probation';
                } elseif ($failedSubjects > $rule->max_failed_subjects && $cards->count() > 0) {
                    $recommended = 'probation';
                }
            }

            return [
                'student' => $student,
                'average_score' => $avg,
                'attendance_percent' => $att['percentage'],
                'failed_subjects' => $failedSubjects,
                'recommended_decision' => $recommended,
                'target_class' => in_array($recommended, ['promoted', 'probation'], true) ? $fromClass->nextClass : ($recommended === 'repeated' ? $fromClass : null),
            ];
        });
    }

    public function executePromotions(
        SchoolClass $fromClass,
        AcademicYear $fromYear,
        AcademicYear $toYear,
        array $decisions,
        array $remarks = []
    ): int {
        return DB::transaction(function () use ($fromClass, $fromYear, $toYear, $decisions, $remarks) {
            $targetTerm = Term::where('academic_year_id', $toYear->id)->orderBy('term_number')->first();
            $processed = 0;

            foreach ($decisions as $studentId => $decision) {
                $student = Student::lockForUpdate()->findOrFail($studentId);
                $toClassId = match ($decision) {
                    'promoted', 'probation' => $fromClass->next_class_id,
                    'repeated' => $fromClass->id,
                    default => null,
                };

                StudentPromotion::updateOrCreate(
                    ['student_id' => $student->id, 'from_academic_year_id' => $fromYear->id],
                    [
                        'to_academic_year_id' => $toYear->id,
                        'from_class_id' => $fromClass->id,
                        'to_class_id' => $toClassId,
                        'decision' => $decision,
                        'recommended_by' => Auth::id(),
                        'approved_by' => Auth::id(),
                        'approved_at' => now(),
                        'remarks' => $remarks[$studentId] ?? null,
                    ]
                );

                // Preserve existing history by closing the current span, never deleting records
                $student->classHistory()->where('outcome', 'current')->update([
                    'end_date' => now()->toDateString(),
                    'outcome' => $decision,
                    'remarks' => $remarks[$studentId] ?? ucfirst($decision),
                ]);

                if ($decision === 'graduated') {
                    $student->update(['status' => 'graduated', 'updated_by' => Auth::id()]);
                } elseif ($decision === 'withdrawn') {
                    $student->update(['status' => 'withdrawn', 'updated_by' => Auth::id()]);
                } elseif ($toClassId) {
                    $toClass = SchoolClass::findOrFail($toClassId);
                    $student->update([
                        'current_level_id' => $toClass->educational_level_id,
                        'current_class_id' => $toClass->id,
                        'current_stream_id' => null,
                        'updated_by' => Auth::id(),
                    ]);

                    StudentClassHistory::create([
                        'student_id' => $student->id,
                        'academic_year_id' => $toYear->id,
                        'class_id' => $toClass->id,
                        'programme_id' => $student->current_programme_id,
                        'start_date' => $toYear->start_date,
                        'outcome' => 'current',
                        'remarks' => ucfirst($decision) . " from {$fromClass->name}",
                        'recorded_by' => Auth::id(),
                    ]);

                    if ($targetTerm) {
                        StudentEnrolment::firstOrCreate(
                            [
                                'student_id' => $student->id,
                                'academic_year_id' => $toYear->id,
                                'term_id' => $targetTerm->id,
                            ],
                            [
                                'class_id' => $toClass->id,
                                'programme_id' => $student->current_programme_id,
                                'status' => 'enrolled',
                                'enrolment_date' => $toYear->start_date,
                                'created_by' => Auth::id(),
                            ]
                        );
                    }
                }

                $processed++;
            }

            $this->audit->log('promotions', 'execute', "Processed {$processed} student promotions from {$fromClass->name}", $fromClass);
            return $processed;
        });
    }
}
