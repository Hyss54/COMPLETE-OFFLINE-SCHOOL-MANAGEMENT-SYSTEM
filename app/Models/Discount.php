<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Discount extends Model
{
    protected $fillable = ['student_id', 'academic_year_id', 'term_id', 'scholarship_id', 'discount_type', 'value', 'reason', 'approved_by', 'status'];

    protected function casts(): array
    {
        return ['value' => 'decimal:2'];
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function scholarship(): BelongsTo { return $this->belongsTo(Scholarship::class); }
}
