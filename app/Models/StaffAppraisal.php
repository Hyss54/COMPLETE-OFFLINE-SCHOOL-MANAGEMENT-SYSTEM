<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffAppraisal extends Model
{
    protected $fillable = ['staff_id', 'academic_year_id', 'appraisal_date', 'rating_score', 'strengths', 'areas_for_improvement', 'appraised_by'];

    protected function casts(): array
    {
        return ['appraisal_date' => 'date', 'rating_score' => 'decimal:2'];
    }

    public function staff(): BelongsTo { return $this->belongsTo(Staff::class); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
}
