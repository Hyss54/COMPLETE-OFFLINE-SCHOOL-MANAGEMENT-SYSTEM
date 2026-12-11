<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Timetable extends Model
{
    protected $fillable = ['academic_year_id', 'term_id', 'class_id', 'stream_id', 'title', 'status', 'created_by'];

    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function term(): BelongsTo { return $this->belongsTo(Term::class); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function stream(): BelongsTo { return $this->belongsTo(ClassStream::class, 'stream_id'); }
    public function entries(): HasMany { return $this->hasMany(TimetableEntry::class); }
}
