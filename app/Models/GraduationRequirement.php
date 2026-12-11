<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GraduationRequirement extends Model
{
    protected $fillable = [
        'educational_level_id',
        'terminal_class_id',
        'name',
        'min_overall_average',
        'min_attendance_percent',
        'require_fee_clearance',
        'require_library_clearance',
        'certificate_title',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_overall_average' => 'decimal:2',
            'min_attendance_percent' => 'decimal:2',
            'require_fee_clearance' => 'boolean',
            'require_library_clearance' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function educationalLevel(): BelongsTo
    {
        return $this->belongsTo(EducationalLevel::class);
    }

    public function terminalClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'terminal_class_id');
    }
}
