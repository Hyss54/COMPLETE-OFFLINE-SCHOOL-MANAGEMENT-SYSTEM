<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeStructure extends Model
{
    protected $fillable = ['academic_year_id', 'term_id', 'educational_level_id', 'class_id', 'programme_id', 'boarding_status', 'fee_category_id', 'amount', 'due_date', 'is_active', 'created_by'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'due_date' => 'date', 'is_active' => 'boolean'];
    }

    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function term(): BelongsTo { return $this->belongsTo(Term::class); }
    public function educationalLevel(): BelongsTo { return $this->belongsTo(EducationalLevel::class); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function programme(): BelongsTo { return $this->belongsTo(Programme::class); }
    public function feeCategory(): BelongsTo { return $this->belongsTo(FeeCategory::class); }
}
