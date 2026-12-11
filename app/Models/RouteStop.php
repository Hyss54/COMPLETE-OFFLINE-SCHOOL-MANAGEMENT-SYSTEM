<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouteStop extends Model
{
    protected $fillable = ['transport_route_id', 'stop_name', 'pickup_time', 'stop_order'];

    public function route(): BelongsTo { return $this->belongsTo(TransportRoute::class, 'transport_route_id'); }
}
