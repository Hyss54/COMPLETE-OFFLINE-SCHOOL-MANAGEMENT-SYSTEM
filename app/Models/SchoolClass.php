<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SchoolClass extends Model
{
    use SoftDeletes;

    protected $table = 'classes';

    protected $fillable = [
        'educational_level_id',
        'name',
        'code',
        'sequence_order',
        'capacity',
        'is_terminal_class',
        'next_class_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_terminal_class' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function educationalLevel(): BelongsTo
    {
        return $this->belongsTo(EducationalLevel::class);
    }

    public function nextClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'next_class_id');
    }

    public function streams(): HasMany
    {
        return $this->hasMany(ClassStream::class, 'class_id');
    }
}
