<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentScheme extends Model
{
    protected $fillable = ['educational_level_id', 'name', 'ca_weight_percent', 'exam_weight_percent', 'components_json', 'position_criteria', 'is_default'];

    protected function casts(): array
    {
        return [
            'ca_weight_percent' => 'decimal:2',
            'exam_weight_percent' => 'decimal:2',
            'components_json' => 'array',
            'is_default' => 'boolean',
        ];
    }

    public function educationalLevel(): BelongsTo { return $this->belongsTo(EducationalLevel::class); }
}
