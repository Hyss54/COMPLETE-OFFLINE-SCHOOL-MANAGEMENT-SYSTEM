<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchemeOfWork extends Model
{
    protected $table = 'schemes_of_work';

    protected $fillable = ['teacher_id', 'academic_year_id', 'term_id', 'class_id', 'subject_id', 'title', 'topics_json', 'status', 'approved_by'];

    protected function casts(): array
    {
        return ['topics_json' => 'array'];
    }

    public function teacher(): BelongsTo { return $this->belongsTo(Staff::class, 'teacher_id'); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function coverageItems(): HasMany { return $this->hasMany(SyllabusCoverage::class, 'scheme_of_work_id')->orderBy('planned_week'); }
}
