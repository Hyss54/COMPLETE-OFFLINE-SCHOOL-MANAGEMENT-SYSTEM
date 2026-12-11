<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentTransfer extends Model
{
    protected $fillable = [
        'student_id',
        'transfer_type',
        'from_class_id',
        'to_class_id',
        'to_stream_id',
        'external_school_name',
        'transfer_date',
        'reason',
        'clearance_status',
        'approved_by',
        'approved_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'transfer_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function fromClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'from_class_id'); }
    public function toClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'to_class_id'); }
    public function toStream(): BelongsTo { return $this->belongsTo(ClassStream::class, 'to_stream_id'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
}
