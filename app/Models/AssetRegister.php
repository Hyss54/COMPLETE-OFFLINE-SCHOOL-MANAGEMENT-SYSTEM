<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AssetRegister extends Model
{
    use SoftDeletes;

    protected $table = 'asset_register';

    protected $fillable = ['asset_tag', 'inventory_category_id', 'name', 'serial_number', 'purchase_date', 'supplier_id', 'purchase_price', 'location', 'department_id', 'condition'];

    protected function casts(): array
    {
        return ['purchase_date' => 'date', 'purchase_price' => 'decimal:2'];
    }

    public function category(): BelongsTo { return $this->belongsTo(InventoryCategory::class, 'inventory_category_id'); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
}
