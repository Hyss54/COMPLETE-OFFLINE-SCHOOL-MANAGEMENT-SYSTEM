<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentEnrolment extends Model
{
    protected $fillable = [
        'student_id',
        'academic_year_id',
        'term_id',
        'class_id',
        'stream_id',
        'programme_id',
        'status',
        'enrolment_date',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'enrolment_date' => 'date',
        ];
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function term(): BelongsTo { return $this->belongsTo(Term::class); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function stream(): BelongsTo { return $this->belongsTo(ClassStream::class, 'stream_id'); }
    public function programme(): BelongsTo { return $this->belongsTo(Programme::class); }
}
