<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use SoftDeletes;

    protected $fillable = ['registration_no', 'vehicle_name', 'capacity', 'status'];

    public function maintenanceLogs(): HasMany { return $this->hasMany(VehicleMaintenance::class)->latest('maintenance_date'); }
    public function fuelLogs(): HasMany { return $this->hasMany(FuelRecord::class)->latest('fuel_date'); }
}
