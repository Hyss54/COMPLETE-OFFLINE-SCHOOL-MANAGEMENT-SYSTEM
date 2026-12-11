<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassSubject extends Model
{
    protected $fillable = ['class_id', 'subject_id', 'programme_id', 'academic_year_id', 'is_compulsory', 'periods_per_week'];

    protected function casts(): array
    {
        return ['is_compulsory' => 'boolean'];
    }

    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function programme(): BelongsTo { return $this->belongsTo(Programme::class); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
}
