<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class School extends Model
{
    protected $fillable = [
        'name',
        'short_name',
        'motto',
        'curriculum_type',
        'registration_code',
        'email',
        'phone',
        'address',
        'digital_gps_address',
        'logo_path',
        'currency_code',
        'currency_symbol',
        'boarding_enabled',
        'transport_enabled',
    ];

    protected function casts(): array
    {
        return [
            'boarding_enabled' => 'boolean',
            'transport_enabled' => 'boolean',
        ];
    }

    public function campuses(): HasMany
    {
        return $this->hasMany(Campus::class);
    }
}
