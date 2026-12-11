<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Examination extends Model
{
    protected $fillable = [
        'academic_year_id', 'term_id', 'educational_level_id', 'assessment_scheme_id',
        'grading_scale_id', 'name', 'exam_type', 'start_date', 'end_date',
        'status', 'published_at', 'published_by',
    ];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'published_at' => 'datetime'];
    }

    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function term(): BelongsTo { return $this->belongsTo(Term::class); }
    public function educationalLevel(): BelongsTo { return $this->belongsTo(EducationalLevel::class); }
    public function assessmentScheme(): BelongsTo { return $this->belongsTo(AssessmentScheme::class); }
    public function gradingScale(): BelongsTo { return $this->belongsTo(GradingScale::class); }
    public function examSubjects(): HasMany { return $this->hasMany(ExaminationSubject::class); }
    public function marks(): HasMany { return $this->hasMany(StudentMark::class); }
    public function approvals(): HasMany { return $this->hasMany(ResultApproval::class)->latest('acted_at'); }
    public function reportCards(): HasMany { return $this->hasMany(ReportCard::class); }
}
