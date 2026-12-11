<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExaminationSubject extends Model
{
    protected $fillable = ['examination_id', 'class_id', 'subject_id', 'exam_date', 'start_time', 'duration_minutes', 'max_ca_score', 'max_exam_score', 'verification_status', 'verified_by'];

    protected function casts(): array
    {
        return ['exam_date' => 'date', 'max_ca_score' => 'decimal:2', 'max_exam_score' => 'decimal:2'];
    }

    public function examination(): BelongsTo { return $this->belongsTo(Examination::class); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
}
