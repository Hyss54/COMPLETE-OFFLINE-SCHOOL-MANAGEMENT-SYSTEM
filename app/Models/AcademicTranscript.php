<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademicTranscript extends Model
{
    public $timestamps = false;

    protected $fillable = ['transcript_no', 'student_id', 'from_year_id', 'to_year_id', 'generated_by', 'verified_by', 'snapshot_json', 'issued_at'];

    protected function casts(): array
    {
        return ['snapshot_json' => 'array', 'issued_at' => 'datetime'];
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}
