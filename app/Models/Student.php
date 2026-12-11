<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'student_id_number',
        'admission_number',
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
        'admission_date',
        'current_level_id',
        'current_class_id',
        'current_stream_id',
        'current_programme_id',
        'house_id',
        'boarding_status',
        'photo_path',
        'qr_token',
        'status',
        'special_support_notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'admission_date' => 'date',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return trim(collect([$this->first_name, $this->middle_name, $this->surname])->filter()->implode(' '));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function currentLevel(): BelongsTo
    {
        return $this->belongsTo(EducationalLevel::class, 'current_level_id');
    }

    public function currentClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'current_class_id');
    }

    public function currentStream(): BelongsTo
    {
        return $this->belongsTo(ClassStream::class, 'current_stream_id');
    }

    public function currentProgramme(): BelongsTo
    {
        return $this->belongsTo(Programme::class, 'current_programme_id');
    }

    public function house(): BelongsTo
    {
        return $this->belongsTo(House::class);
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'student_guardians')
            ->withPivot(['relationship', 'is_primary', 'is_emergency_contact', 'is_authorized_pickup', 'receives_fee_notices'])
            ->withTimestamps();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class)->latest();
    }

    public function enrolments(): HasMany
    {
        return $this->hasMany(StudentEnrolment::class)->latest('enrolment_date');
    }

    public function classHistory(): HasMany
    {
        return $this->hasMany(StudentClassHistory::class)->orderByDesc('start_date');
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(StudentTransfer::class)->latest('transfer_date');
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(StudentWithdrawal::class)->latest();
    }

    public function awards(): HasMany
    {
        return $this->hasMany(StudentAward::class)->latest('awarded_date');
    }

    public function emergencyContacts(): HasMany
    {
        return $this->hasMany(StudentEmergencyContact::class)->orderBy('priority');
    }
}
