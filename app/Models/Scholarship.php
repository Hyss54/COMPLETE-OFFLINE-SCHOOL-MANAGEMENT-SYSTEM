<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Scholarship extends Model
{
    protected $fillable = ['name', 'code', 'coverage_type', 'coverage_value', 'sponsor_name', 'is_active'];

    protected function casts(): array
    {
        return ['coverage_value' => 'decimal:2', 'is_active' => 'boolean'];
    }
}
