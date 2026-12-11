<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherSubjectAssignment extends Model
{
    protected $fillable = ['staff_id', 'academic_year_id', 'term_id', 'class_id', 'stream_id', 'subject_id', 'is_active', 'assigned_by'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function staff(): BelongsTo { return $this->belongsTo(Staff::class); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function stream(): BelongsTo { return $this->belongsTo(ClassStream::class, 'stream_id'); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
}
