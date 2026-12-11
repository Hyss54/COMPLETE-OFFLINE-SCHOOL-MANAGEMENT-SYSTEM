<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookReturn extends Model
{
    protected $fillable = ['book_borrowing_id', 'returned_at', 'condition_on_return', 'received_by', 'remarks'];

    protected function casts(): array
    {
        return ['returned_at' => 'datetime'];
    }

    public function borrowing(): BelongsTo { return $this->belongsTo(BookBorrowing::class, 'book_borrowing_id'); }
}
