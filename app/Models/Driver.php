<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Driver extends Model
{
    protected $fillable = ['staff_id', 'full_name', 'license_no', 'license_expiry', 'phone', 'is_active'];

    protected function casts(): array
    {
        return ['license_expiry' => 'date', 'is_active' => 'boolean'];
    }
}
