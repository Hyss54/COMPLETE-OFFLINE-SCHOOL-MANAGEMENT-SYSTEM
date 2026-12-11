<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LibraryFine extends Model
{
    protected $fillable = ['book_borrowing_id', 'amount', 'paid_amount', 'status', 'collected_by'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_amount' => 'decimal:2'];
    }

    public function borrowing(): BelongsTo { return $this->belongsTo(BookBorrowing::class, 'book_borrowing_id'); }
}
