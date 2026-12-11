<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Dormitory extends Model
{
    use SoftDeletes;

    protected $fillable = ['house_id', 'name', 'gender', 'supervisor_staff_id', 'capacity', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function house(): BelongsTo { return $this->belongsTo(House::class); }
    public function supervisor(): BelongsTo { return $this->belongsTo(Staff::class, 'supervisor_staff_id'); }
    public function rooms(): HasMany { return $this->hasMany(DormitoryRoom::class); }
}
