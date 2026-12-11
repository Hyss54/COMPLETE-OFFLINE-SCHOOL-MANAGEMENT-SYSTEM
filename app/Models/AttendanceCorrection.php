<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceCorrection extends Model
{
    public $timestamps = false;

    protected $fillable = ['student_attendance_id', 'previous_status', 'new_status', 'reason', 'corrected_by', 'approved_by', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function attendance(): BelongsTo { return $this->belongsTo(StudentAttendance::class, 'student_attendance_id'); }
    public function corrector(): BelongsTo { return $this->belongsTo(User::class, 'corrected_by'); }
}
