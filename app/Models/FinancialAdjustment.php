<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialAdjustment extends Model
{
    protected $fillable = ['student_invoice_id', 'student_payment_id', 'adjustment_type', 'amount', 'reason', 'requested_by', 'approved_by', 'status', 'approved_at'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'approved_at' => 'datetime'];
    }

    public function invoice(): BelongsTo { return $this->belongsTo(StudentInvoice::class, 'student_invoice_id'); }
    public function payment(): BelongsTo { return $this->belongsTo(StudentPayment::class, 'student_payment_id'); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
}
