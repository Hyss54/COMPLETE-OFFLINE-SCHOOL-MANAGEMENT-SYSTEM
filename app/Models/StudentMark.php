<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentMark extends Model
{
    protected $fillable = [
        'examination_id', 'examination_subject_id', 'student_id', 'class_id', 'subject_id',
        'ca_score', 'exam_score', 'total_score', 'competency_level', 'grade_label', 'remark',
        'subject_position', 'is_absent', 'entered_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'ca_score' => 'decimal:2',
            'exam_score' => 'decimal:2',
            'total_score' => 'decimal:2',
            'is_absent' => 'boolean',
        ];
    }

    public function examination(): BelongsTo { return $this->belongsTo(Examination::class); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
}
