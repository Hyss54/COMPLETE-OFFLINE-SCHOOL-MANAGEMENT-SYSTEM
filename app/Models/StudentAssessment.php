<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAssessment extends Model
{
    protected $fillable = ['academic_year_id', 'term_id', 'class_id', 'subject_id', 'student_id', 'assessment_type_id', 'title', 'score', 'max_score', 'recorded_by'];

    protected function casts(): array
    {
        return ['score' => 'decimal:2', 'max_score' => 'decimal:2'];
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function assessmentType(): BelongsTo { return $this->belongsTo(AssessmentType::class); }
}
