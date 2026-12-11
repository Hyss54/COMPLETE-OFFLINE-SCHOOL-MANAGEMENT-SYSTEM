<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentCredit extends Model
{
    protected $fillable = ['student_id', 'source_payment_id', 'amount', 'remaining_amount', 'notes'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'remaining_amount' => 'decimal:2'];
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}
