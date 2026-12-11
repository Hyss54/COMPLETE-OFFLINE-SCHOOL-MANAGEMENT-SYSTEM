<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassTeacherAssignment extends Model
{
    protected $fillable = ['staff_id', 'academic_year_id', 'class_id', 'stream_id', 'is_assistant', 'is_active'];

    protected function casts(): array
    {
        return ['is_assistant' => 'boolean', 'is_active' => 'boolean'];
    }

    public function staff(): BelongsTo { return $this->belongsTo(Staff::class); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function stream(): BelongsTo { return $this->belongsTo(ClassStream::class, 'stream_id'); }
}
