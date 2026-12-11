<?php

namespace App\Services\Academic;

use App\Models\AssessmentScheme;
use App\Models\ClassSubject;
use App\Models\Examination;
use App\Models\ExaminationSubject;
use App\Models\GradingScale;
use App\Models\ReportCard;
use App\Models\ResultApproval;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentMark;
use App\Services\Security\AuditService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ExaminationService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly AttendanceService $attendance,
    ) {}

    public function createExamination(array $data): Examination
    {
        return DB::transaction(function () use ($data) {
            $scheme = AssessmentScheme::findOrFail($data['assessment_scheme_id']);
            $exam = Examination::create([
                ...$data,
                'status' => 'open_for_entry',
            ]);

            $classes = SchoolClass::where('educational_level_id', $exam->educational_level_id)
                ->where('is_active', true)
                ->get();

            foreach ($classes as $cls) {
                $subjectIds = ClassSubject::where('class_id', $cls->id)
                    ->where('academic_year_id', $exam->academic_year_id)
                    ->pluck('subject_id');

                foreach ($subjectIds as $subjectId) {
                    ExaminationSubject::firstOrCreate(
                        [
                            'examination_id' => $exam->id,
                            'class_id' => $cls->id,
                            'subject_id' => $subjectId,
                        ],
                        [
                            'max_ca_score' => $scheme->ca_weight_percent,
                            'max_exam_score' => $scheme->exam_weight_percent,
                            'verification_status' => 'pending',
                        ]
                    );
                }
            }

            $this->audit->log('examinations', 'create', "Created examination {$exam->name}", $exam);
            return $exam;
        });
    }

    public function saveMarks(ExaminationSubject $examSubject, array $rows): void
    {
        $exam = $examSubject->examination()->with('gradingScale.details', 'assessmentScheme')->firstOrFail();

        if (in_array($exam->status, ['approved', 'published'], true)) {
            throw new RuntimeException('Marks are locked because this examination has already been approved or published.');
        }

        $scaleDetails = $exam->gradingScale->details;
        $isCompetency = $exam->gradingScale->scale_type === 'competency';

        DB::transaction(function () use ($exam, $examSubject, $rows, $scaleDetails, $isCompetency) {
            foreach ($rows as $studentId => $row) {
                $isAbsent = ! empty($row['is_absent']);
                $ca = $isAbsent ? 0.0 : round((float) ($row['ca_score'] ?? 0), 2);
                $ex = $isAbsent ? 0.0 : round((float) ($row['exam_score'] ?? 0), 2);

                if ($ca > (float) $examSubject->max_ca_score || $ex > (float) $examSubject->max_exam_score) {
                    throw new RuntimeException("Score exceeds maximum allowed ({$examSubject->max_ca_score} CA / {$examSubject->max_exam_score} Exam) for student #{$studentId}.");
                }

                $total = round($ca + $ex, 2);
                $matched = $scaleDetails->first(fn ($d) => $total >= (float) $d->min_score && $total <= (float) $d->max_score);

                $competencyLevel = $isCompetency ? ($row['competency_level'] ?? $matched?->grade_label) : null;
                $gradeLabel = $isAbsent ? 'ABS' : ($matched?->grade_label ?? null);
                $remark = $isAbsent ? 'Absent' : ($matched?->remark ?? '');

                StudentMark::updateOrCreate(
                    [
                        'examination_id' => $exam->id,
                        'student_id' => $studentId,
                        'subject_id' => $examSubject->subject_id,
                    ],
                    [
                        'examination_subject_id' => $examSubject->id,
                        'class_id' => $examSubject->class_id,
                        'ca_score' => $ca,
                        'exam_score' => $ex,
                        'total_score' => $total,
                        'competency_level' => $competencyLevel,
                        'grade_label' => $gradeLabel,
                        'remark' => $remark,
                        'is_absent' => $isAbsent,
                        'entered_by' => Auth::id(),
                        'updated_by' => Auth::id(),
                    ]
                );
            }

            // Compute subject positions unless competency mode
            if (! $isCompetency) {
                $ordered = StudentMark::where('examination_subject_id', $examSubject->id)
                    ->where('is_absent', false)
                    ->orderByDesc('total_score')
                    ->get();

                $rank = 0;
                $prevScore = null;
                foreach ($ordered as $idx => $mark) {
                    if ($prevScore === null || (float) $mark->total_score < $prevScore) {
                        $rank = $idx + 1;
                    }
                    $mark->update(['subject_position' => $rank]);
                    $prevScore = (float) $mark->total_score;
                }
            }

            $examSubject->update(['verification_status' => 'entered']);
            $this->audit->log('examinations', 'save_marks', "Saved marks for {$examSubject->schoolClass->name} — {$examSubject->subject->name}", $examSubject);
        });
    }

    public function verifyExamSubject(ExaminationSubject $examSubject): void
    {
        $examSubject->update([
            'verification_status' => 'verified',
            'verified_by' => Auth::id(),
        ]);

        $this->audit->log('examinations', 'verify_subject', "Verified marks for {$examSubject->schoolClass->name} — {$examSubject->subject->name}", $examSubject);
    }

    public function actOnApproval(Examination $exam, string $stage, string $decision, ?string $comments = null): void
    {
        DB::transaction(function () use ($exam, $stage, $decision, $comments) {
            ResultApproval::create([
                'examination_id' => $exam->id,
                'stage' => $stage,
                'decision' => $decision,
                'comments' => $comments,
                'acted_by' => Auth::id(),
                'acted_at' => now(),
            ]);

            if ($decision === 'returned') {
                $exam->update(['status' => 'open_for_entry']);
            } elseif ($stage === 'exam_officer') {
                $exam->update(['status' => 'submitted']);
            } elseif (in_array($stage, ['asst_head_academic', 'headmaster'], true)) {
                $exam->update(['status' => 'approved']);
                $exam->examSubjects()->update(['verification_status' => 'approved']);
            }

            $this->audit->log('examinations', "approval_{$decision}", "Stage {$stage}: {$decision} for {$exam->name}", $exam);
        });
    }

    public function publishResults(Examination $exam): void
    {
        if ($exam->status !== 'approved' && $exam->status !== 'published') {
            throw new RuntimeException('Results cannot be published until Academic Approval is granted.');
        }

        $exam->load('assessmentScheme');
        $positionCriteria = $exam->assessmentScheme->position_criteria ?? 'total_marks';

        DB::transaction(function () use ($exam, $positionCriteria) {
            $classIds = $exam->examSubjects()->pluck('class_id')->unique();

            foreach ($classIds as $classId) {
                $students = Student::where('current_class_id', $classId)
                    ->where('status', 'active')
                    ->get();

                $classSize = $students->count();
                $cards = [];

                foreach ($students as $student) {
                    $marks = StudentMark::where('examination_id', $exam->id)
                        ->where('student_id', $student->id)
                        ->get();

                    $total = round((float) $marks->sum('total_score'), 2);
                    $avg = $marks->count() > 0 ? round($total / $marks->count(), 2) : 0.0;
                    $att = $this->attendance->studentSummary($student->id, $exam->academic_year_id, $exam->term_id);

                    $card = ReportCard::updateOrCreate(
                        ['examination_id' => $exam->id, 'student_id' => $student->id],
                        [
                            'class_id' => $classId,
                            'total_marks' => $total,
                            'average_score' => $avg,
                            'class_size' => $classSize,
                            'attendance_days' => $att['total_days'],
                            'attendance_present' => $att['present_days'],
                            'is_published' => true,
                            'generated_at' => now(),
                        ]
                    );

                    $cards[] = $card;
                }

                if ($positionCriteria !== 'none') {
                    $sortField = $positionCriteria === 'average' ? 'average_score' : 'total_marks';
                    $sorted = collect($cards)->sortByDesc(fn ($c) => (float) $c->{$sortField})->values();

                    $rank = 0;
                    $prev = null;
                    foreach ($sorted as $idx => $card) {
                        $val = (float) $card->{$sortField};
                        if ($prev === null || $val < $prev) {
                            $rank = $idx + 1;
                        }
                        $card->update(['class_position' => $rank]);
                        $prev = $val;
                    }
                }
            }

            $exam->update([
                'status' => 'published',
                'published_at' => now(),
                'published_by' => Auth::id(),
            ]);

            $this->audit->log('examinations', 'publish', "Published results and generated report cards for {$exam->name}", $exam);
        });
    }
}
