<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    protected $fillable = ['teacher_id', 'academic_year_id', 'term_id', 'class_id', 'stream_id', 'subject_id', 'title', 'instructions', 'max_score', 'due_date', 'attachment_path', 'status'];

    protected function casts(): array
    {
        return ['due_date' => 'datetime', 'max_score' => 'decimal:2'];
    }

    public function teacher(): BelongsTo { return $this->belongsTo(Staff::class, 'teacher_id'); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function submissions(): HasMany { return $this->hasMany(AssignmentSubmission::class); }
}
