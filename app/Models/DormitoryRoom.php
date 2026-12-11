<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DormitoryRoom extends Model
{
    protected $fillable = ['dormitory_id', 'room_number', 'capacity'];

    public function dormitory(): BelongsTo { return $this->belongsTo(Dormitory::class); }
    public function beds(): HasMany { return $this->hasMany(DormitoryBed::class); }
}
