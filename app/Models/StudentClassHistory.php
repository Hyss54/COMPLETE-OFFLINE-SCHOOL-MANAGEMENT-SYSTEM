<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentClassHistory extends Model
{
    protected $table = 'student_class_history';

    protected $fillable = [
        'student_id',
        'academic_year_id',
        'class_id',
        'stream_id',
        'programme_id',
        'start_date',
        'end_date',
        'outcome',
        'remarks',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function stream(): BelongsTo { return $this->belongsTo(ClassStream::class, 'stream_id'); }
    public function programme(): BelongsTo { return $this->belongsTo(Programme::class); }
}
