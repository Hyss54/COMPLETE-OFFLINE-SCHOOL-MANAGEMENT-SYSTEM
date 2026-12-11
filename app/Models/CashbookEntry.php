<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashbookEntry extends Model
{
    public $timestamps = false;

    protected $fillable = ['entry_date', 'entry_type', 'reference_no', 'source_type', 'source_id', 'description', 'debit_amount', 'credit_amount', 'payment_method_id', 'recorded_by', 'created_at'];

    protected function casts(): array
    {
        return ['entry_date' => 'date', 'debit_amount' => 'decimal:2', 'credit_amount' => 'decimal:2', 'created_at' => 'datetime'];
    }

    public function paymentMethod(): BelongsTo { return $this->belongsTo(PaymentMethod::class); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }
}
