<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockIssue extends Model
{
    protected $fillable = ['issue_no', 'inventory_item_id', 'department_id', 'issued_to_staff_id', 'quantity', 'issue_date', 'issued_by', 'remarks'];

    protected function casts(): array
    {
        return ['issue_date' => 'date', 'quantity' => 'decimal:2'];
    }

    public function item(): BelongsTo { return $this->belongsTo(InventoryItem::class, 'inventory_item_id'); }
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function staff(): BelongsTo { return $this->belongsTo(Staff::class, 'issued_to_staff_id'); }
}
