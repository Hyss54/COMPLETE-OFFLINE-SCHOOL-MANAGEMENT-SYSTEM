<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentDisciplinaryRecord extends Model
{
    protected $fillable = [
        'student_id', 'academic_year_id', 'term_id', 'incident_date', 'severity',
        'category', 'description', 'investigation_notes', 'sanction', 'corrective_action',
        'parent_notified', 'counseling_referred', 'reported_by', 'reviewed_by', 'status',
    ];

    protected function casts(): array
    {
        return ['incident_date' => 'date', 'parent_notified' => 'boolean', 'counseling_referred' => 'boolean'];
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function reporter(): BelongsTo { return $this->belongsTo(User::class, 'reported_by'); }
}
