<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleMaintenance extends Model
{
    protected $table = 'vehicle_maintenance';

    protected $fillable = ['vehicle_id', 'maintenance_date', 'description', 'cost', 'vendor', 'recorded_by'];

    protected function casts(): array
    {
        return ['maintenance_date' => 'date', 'cost' => 'decimal:2'];
    }

    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
}
