<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StaffPosition extends Model
{
    protected $fillable = ['title', 'code', 'category'];

    public function staff(): HasMany
    {
        return $this->hasMany(Staff::class);
    }
}
