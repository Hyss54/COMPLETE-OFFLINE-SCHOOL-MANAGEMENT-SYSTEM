<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoardingRollCall extends Model
{
    protected $fillable = ['dormitory_id', 'student_id', 'roll_date', 'session_type', 'status', 'recorded_by'];

    protected function casts(): array
    {
        return ['roll_date' => 'date'];
    }

    public function dormitory(): BelongsTo { return $this->belongsTo(Dormitory::class); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}
