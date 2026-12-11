<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuelRecord extends Model
{
    protected $fillable = ['vehicle_id', 'fuel_date', 'liters', 'cost', 'odometer_km', 'recorded_by'];

    protected function casts(): array
    {
        return ['fuel_date' => 'date', 'liters' => 'decimal:2', 'cost' => 'decimal:2'];
    }

    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
}
