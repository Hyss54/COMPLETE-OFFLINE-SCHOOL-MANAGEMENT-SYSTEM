<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradingScale extends Model
{
    protected $fillable = ['educational_level_id', 'name', 'scale_type', 'is_default'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function educationalLevel(): BelongsTo { return $this->belongsTo(EducationalLevel::class); }
    public function details(): HasMany { return $this->hasMany(GradingScaleDetail::class)->orderBy('sort_order'); }
}
