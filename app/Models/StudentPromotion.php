<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentPromotion extends Model
{
    protected $fillable = ['student_id', 'from_academic_year_id', 'to_academic_year_id', 'from_class_id', 'to_class_id', 'decision', 'recommended_by', 'approved_by', 'approved_at', 'remarks'];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime'];
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function fromYear(): BelongsTo { return $this->belongsTo(AcademicYear::class, 'from_academic_year_id'); }
    public function toYear(): BelongsTo { return $this->belongsTo(AcademicYear::class, 'to_academic_year_id'); }
    public function fromClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'from_class_id'); }
    public function toClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'to_class_id'); }
}
