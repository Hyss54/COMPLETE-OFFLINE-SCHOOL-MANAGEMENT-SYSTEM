<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EducationalLevel extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'category',
        'sort_order',
        'grading_mode',
        'has_programmes',
        'is_active',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'has_programmes' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'educational_level_id')->orderBy('sequence_order');
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'current_level_id');
    }

    public function programmes(): HasMany
    {
        return $this->hasMany(Programme::class);
    }

    public function promotionRules(): HasMany
    {
        return $this->hasMany(PromotionRule::class);
    }

    public function graduationRequirements(): HasMany
    {
        return $this->hasMany(GraduationRequirement::class);
    }
}
