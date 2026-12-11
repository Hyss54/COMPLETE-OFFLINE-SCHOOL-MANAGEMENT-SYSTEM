<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StudentPayment extends Model
{
    protected $fillable = ['transaction_ref', 'idempotency_key', 'student_id', 'student_invoice_id', 'payment_method_id', 'external_reference', 'payment_date', 'amount', 'status', 'received_by', 'verified_by', 'verified_at', 'notes'];

    protected function casts(): array
    {
        return ['payment_date' => 'date', 'amount' => 'decimal:2', 'verified_at' => 'datetime'];
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function invoice(): BelongsTo { return $this->belongsTo(StudentInvoice::class, 'student_invoice_id'); }
    public function paymentMethod(): BelongsTo { return $this->belongsTo(PaymentMethod::class); }
    public function receipt(): HasOne { return $this->hasOne(PaymentReceipt::class); }
    public function receiver(): BelongsTo { return $this->belongsTo(User::class, 'received_by'); }
    public function verifier(): BelongsTo { return $this->belongsTo(User::class, 'verified_by'); }
}
