<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAward extends Model
{
    protected $fillable = [
        'student_id',
        'academic_year_id',
        'term_id',
        'title',
        'category',
        'awarded_date',
        'description',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'awarded_date' => 'date',
        ];
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function term(): BelongsTo { return $this->belongsTo(Term::class); }
}
