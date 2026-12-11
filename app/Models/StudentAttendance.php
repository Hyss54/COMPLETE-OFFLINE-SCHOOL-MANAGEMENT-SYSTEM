<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentAttendance extends Model
{
    protected $table = 'student_attendance';

    protected $fillable = ['attendance_session_id', 'student_id', 'attendance_date', 'status', 'remarks', 'marked_by'];

    protected function casts(): array
    {
        return ['attendance_date' => 'date'];
    }

    public function session(): BelongsTo { return $this->belongsTo(AttendanceSession::class, 'attendance_session_id'); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function corrections(): HasMany { return $this->hasMany(AttendanceCorrection::class)->latest('created_at'); }
}
