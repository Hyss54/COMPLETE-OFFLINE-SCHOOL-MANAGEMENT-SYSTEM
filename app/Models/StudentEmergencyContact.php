<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentEmergencyContact extends Model
{
    protected $fillable = [
        'student_id',
        'contact_name',
        'relationship',
        'phone',
        'alternate_phone',
        'priority',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
