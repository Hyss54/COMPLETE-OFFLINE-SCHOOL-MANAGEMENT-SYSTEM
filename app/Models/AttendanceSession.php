<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceSession extends Model
{
    protected $fillable = ['academic_year_id', 'term_id', 'class_id', 'stream_id', 'attendance_date', 'marked_by', 'total_present', 'total_absent', 'is_locked'];

    protected function casts(): array
    {
        return ['attendance_date' => 'date', 'is_locked' => 'boolean'];
    }

    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function stream(): BelongsTo { return $this->belongsTo(ClassStream::class, 'stream_id'); }
    public function entries(): HasMany { return $this->hasMany(StudentAttendance::class); }
    public function marker(): BelongsTo { return $this->belongsTo(User::class, 'marked_by'); }
}
