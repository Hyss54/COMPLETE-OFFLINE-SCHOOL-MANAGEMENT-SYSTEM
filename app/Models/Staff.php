<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Staff extends Model
{
    use SoftDeletes;

    protected $table = 'staff';

    protected $fillable = [
        'user_id', 'staff_id_number', 'first_name', 'middle_name', 'surname',
        'gender', 'date_of_birth', 'phone', 'email', 'residential_address',
        'department_id', 'staff_position_id', 'staff_category', 'employment_date',
        'employment_status', 'emergency_contact_name', 'emergency_contact_phone',
        'photo_path', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date', 'employment_date' => 'date'];
    }

    public function getFullNameAttribute(): string
    {
        return trim(collect([$this->first_name, $this->middle_name, $this->surname])->filter()->implode(' '));
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function position(): BelongsTo { return $this->belongsTo(StaffPosition::class, 'staff_position_id'); }
    public function subjectAssignments(): HasMany { return $this->hasMany(TeacherSubjectAssignment::class); }
    public function classTeacherAssignments(): HasMany { return $this->hasMany(ClassTeacherAssignment::class); }
    public function qualifications(): HasMany { return $this->hasMany(StaffQualification::class); }
    public function documents(): HasMany { return $this->hasMany(StaffDocument::class); }
    public function leaveApplications(): HasMany { return $this->hasMany(LeaveApplication::class)->latest(); }
    public function appraisals(): HasMany { return $this->hasMany(StaffAppraisal::class)->latest('appraisal_date'); }
    public function payrollRecords(): HasMany { return $this->hasMany(PayrollRecord::class)->orderByDesc('pay_year')->orderByDesc('pay_month'); }
}
