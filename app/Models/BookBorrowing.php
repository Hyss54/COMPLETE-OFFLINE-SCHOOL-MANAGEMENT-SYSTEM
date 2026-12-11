<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BookBorrowing extends Model
{
    protected $fillable = ['book_copy_id', 'borrower_type', 'borrower_id', 'borrowed_at', 'due_date', 'issued_by', 'status'];

    protected function casts(): array
    {
        return ['borrowed_at' => 'datetime', 'due_date' => 'date'];
    }

    public function copy(): BelongsTo { return $this->belongsTo(BookCopy::class, 'book_copy_id'); }
    public function bookReturn(): HasOne { return $this->hasOne(BookReturn::class); }
    public function fines(): HasMany { return $this->hasMany(LibraryFine::class); }
}
