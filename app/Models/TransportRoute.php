<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportRoute extends Model
{
    protected $fillable = ['route_name', 'route_code', 'vehicle_id', 'driver_id', 'term_fee', 'is_active'];

    protected function casts(): array
    {
        return ['term_fee' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function driver(): BelongsTo { return $this->belongsTo(Driver::class); }
    public function stops(): HasMany { return $this->hasMany(RouteStop::class)->orderBy('stop_order'); }
}
