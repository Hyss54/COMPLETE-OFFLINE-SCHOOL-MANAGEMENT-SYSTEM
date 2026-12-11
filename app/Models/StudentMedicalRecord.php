<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentMedicalRecord extends Model
{
    protected $fillable = [
        'student_id', 'record_type', 'blood_group', 'allergies', 'chronic_conditions',
        'visit_date', 'symptoms', 'diagnosis_notes', 'medication_given', 'referred_to', 'recorded_by',
    ];

    protected function casts(): array
    {
        return ['visit_date' => 'datetime'];
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }
}
