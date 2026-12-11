<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentWithdrawal extends Model
{
    protected $fillable = [
        'student_id',
        'requested_by',
        'withdrawal_date',
        'reason',
        'academic_cleared',
        'academic_cleared_by',
        'finance_cleared',
        'finance_cleared_by',
        'status',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'withdrawal_date' => 'date',
            'academic_cleared' => 'boolean',
            'finance_cleared' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
}
