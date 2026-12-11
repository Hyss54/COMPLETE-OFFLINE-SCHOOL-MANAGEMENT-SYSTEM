<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolEvent extends Model
{
    protected $fillable = ['academic_year_id', 'term_id', 'title', 'event_date', 'start_time', 'end_time', 'venue', 'description', 'created_by'];

    protected function casts(): array
    {
        return ['event_date' => 'date'];
    }

    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function term(): BelongsTo { return $this->belongsTo(Term::class); }
}
