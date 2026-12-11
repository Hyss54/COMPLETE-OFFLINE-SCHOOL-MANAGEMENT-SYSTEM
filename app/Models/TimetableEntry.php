<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableEntry extends Model
{
    protected $fillable = ['timetable_id', 'day_of_week', 'period_id', 'subject_id', 'teacher_id', 'classroom_id', 'is_double_period'];

    protected function casts(): array
    {
        return ['is_double_period' => 'boolean'];
    }

    public function timetable(): BelongsTo { return $this->belongsTo(Timetable::class); }
    public function period(): BelongsTo { return $this->belongsTo(Period::class); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function teacher(): BelongsTo { return $this->belongsTo(Staff::class, 'teacher_id'); }
    public function classroom(): BelongsTo { return $this->belongsTo(Classroom::class); }
}
