<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Period extends Model
{
    protected $fillable = [
        'name',
        'period_number',
        'start_time',
        'end_time',
        'is_break',
        'applicable_level_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_break' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function applicableLevel(): BelongsTo
    {
        return $this->belongsTo(EducationalLevel::class, 'applicable_level_id');
    }
}
