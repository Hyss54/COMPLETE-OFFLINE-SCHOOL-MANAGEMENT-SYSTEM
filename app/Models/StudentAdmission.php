<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentAdmission extends Model
{
    protected $fillable = [
        'application_no',
        'first_name',
        'middle_name',
        'surname',
        'gender',
        'date_of_birth',
        'nationality',
        'religion',
        'residential_address',
        'gps_address',
        'previous_school',
        'preferred_level_id',
        'preferred_class_id',
        'preferred_programme_id',
        'boarding_preference',
        'special_support_notes',
        'guardian_payload',
        'entrance_score',
        'entrance_notes',
        'status',
        'reviewed_by',
        'reviewed_at',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'enrolled_student_id',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'guardian_payload' => 'array',
            'entrance_score' => 'decimal:2',
            'reviewed_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return trim(collect([$this->first_name, $this->middle_name, $this->surname])->filter()->implode(' '));
    }

    public function preferredLevel(): BelongsTo
    {
        return $this->belongsTo(EducationalLevel::class, 'preferred_level_id');
    }

    public function preferredClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'preferred_class_id');
    }

    public function preferredProgramme(): BelongsTo
    {
        return $this->belongsTo(Programme::class, 'preferred_programme_id');
    }

    public function enrolledStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'enrolled_student_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class, 'admission_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
