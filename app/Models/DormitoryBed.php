<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DormitoryBed extends Model
{
    protected $fillable = ['dormitory_room_id', 'bed_code', 'status'];

    public function room(): BelongsTo { return $this->belongsTo(DormitoryRoom::class, 'dormitory_room_id'); }
}
