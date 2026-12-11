<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SyllabusCoverage extends Model
{
    protected $table = 'syllabus_coverage';

    protected $fillable = ['scheme_of_work_id', 'topic_name', 'planned_week', 'completed_date', 'coverage_percent', 'remarks', 'updated_by'];

    protected function casts(): array
    {
        return ['completed_date' => 'date'];
    }

    public function scheme(): BelongsTo { return $this->belongsTo(SchemeOfWork::class, 'scheme_of_work_id'); }
}
