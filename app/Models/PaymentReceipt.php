<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentReceipt extends Model
{
    public $timestamps = false;

    protected $fillable = ['receipt_no', 'student_payment_id', 'issued_at', 'issued_by', 'print_count', 'is_void', 'void_reason', 'created_at'];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'is_void' => 'boolean', 'created_at' => 'datetime'];
    }

    public function payment(): BelongsTo { return $this->belongsTo(StudentPayment::class, 'student_payment_id'); }
    public function issuer(): BelongsTo { return $this->belongsTo(User::class, 'issued_by'); }
}
