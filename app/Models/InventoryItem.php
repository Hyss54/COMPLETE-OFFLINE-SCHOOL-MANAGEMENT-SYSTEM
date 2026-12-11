<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryItem extends Model
{
    use SoftDeletes;

    protected $fillable = ['inventory_category_id', 'item_code', 'name', 'unit', 'quantity_on_hand', 'reorder_level', 'unit_cost'];

    protected function casts(): array
    {
        return ['quantity_on_hand' => 'decimal:2', 'reorder_level' => 'decimal:2', 'unit_cost' => 'decimal:2'];
    }

    public function category(): BelongsTo { return $this->belongsTo(InventoryCategory::class, 'inventory_category_id'); }
    public function transactions(): HasMany { return $this->hasMany(InventoryTransaction::class)->latest('created_at'); }
    public function isLowStock(): bool { return (float) $this->quantity_on_hand <= (float) $this->reorder_level; }
}
