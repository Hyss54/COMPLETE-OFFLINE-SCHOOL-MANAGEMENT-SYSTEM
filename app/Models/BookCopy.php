<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookCopy extends Model
{
    protected $fillable = ['library_book_id', 'accession_no', 'barcode', 'status'];

    public function book(): BelongsTo { return $this->belongsTo(LibraryBook::class, 'library_book_id'); }
}
