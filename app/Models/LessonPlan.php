<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonPlan extends Model
{
    protected $fillable = [
        'teacher_id', 'academic_year_id', 'term_id', 'class_id', 'subject_id',
        'week_number', 'topic', 'objectives', 'activities', 'resources',
        'status', 'reviewed_by', 'review_notes',
    ];

    public function teacher(): BelongsTo { return $this->belongsTo(Staff::class, 'teacher_id'); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function term(): BelongsTo { return $this->belongsTo(Term::class); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
}
