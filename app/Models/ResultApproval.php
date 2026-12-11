<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResultApproval extends Model
{
    public $timestamps = false;

    protected $fillable = ['examination_id', 'class_id', 'stage', 'decision', 'comments', 'acted_by', 'acted_at'];

    protected function casts(): array
    {
        return ['acted_at' => 'datetime'];
    }

    public function examination(): BelongsTo { return $this->belongsTo(Examination::class); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'acted_by'); }
}
