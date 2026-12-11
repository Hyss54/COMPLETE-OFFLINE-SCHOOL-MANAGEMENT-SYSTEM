<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportCard extends Model
{
    protected $fillable = [
        'examination_id', 'student_id', 'class_id', 'total_marks', 'average_score',
        'class_position', 'class_size', 'attendance_days', 'attendance_present',
        'conduct', 'interest', 'promoted_to_class_id', 'is_published', 'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'total_marks' => 'decimal:2',
            'average_score' => 'decimal:2',
            'is_published' => 'boolean',
            'generated_at' => 'datetime',
        ];
    }

    public function examination(): BelongsTo { return $this->belongsTo(Examination::class); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function comments(): HasMany { return $this->hasMany(ReportCardComment::class); }
}
