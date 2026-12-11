<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromotionRule extends Model
{
    protected $fillable = [
        'educational_level_id',
        'name',
        'min_average_score',
        'min_attendance_percent',
        'max_failed_subjects',
        'require_core_pass',
        'auto_recommend',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'min_average_score' => 'decimal:2',
            'min_attendance_percent' => 'decimal:2',
            'require_core_pass' => 'boolean',
            'auto_recommend' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function educationalLevel(): BelongsTo
    {
        return $this->belongsTo(EducationalLevel::class);
    }
}
