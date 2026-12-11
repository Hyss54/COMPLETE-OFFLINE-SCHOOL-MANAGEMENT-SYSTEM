<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    protected $fillable = ['student_invoice_id', 'fee_category_id', 'description', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function invoice(): BelongsTo { return $this->belongsTo(StudentInvoice::class, 'student_invoice_id'); }
    public function feeCategory(): BelongsTo { return $this->belongsTo(FeeCategory::class); }
}
