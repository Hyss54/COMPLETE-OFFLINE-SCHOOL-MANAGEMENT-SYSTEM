<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoardingAllocation extends Model
{
    protected $fillable = ['student_id', 'academic_year_id', 'term_id', 'dormitory_bed_id', 'allocated_by', 'status'];

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function bed(): BelongsTo { return $this->belongsTo(DormitoryBed::class, 'dormitory_bed_id'); }
}
