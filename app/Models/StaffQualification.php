<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffQualification extends Model
{
    protected $fillable = ['staff_id', 'qualification_title', 'institution', 'year_obtained', 'specialization'];

    public function staff(): BelongsTo { return $this->belongsTo(Staff::class); }
}
