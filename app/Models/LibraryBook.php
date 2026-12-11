<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LibraryBook extends Model
{
    use SoftDeletes;

    protected $fillable = ['library_category_id', 'isbn', 'title', 'author', 'publisher', 'publication_year', 'total_copies', 'available_copies', 'shelf_location'];

    public function category(): BelongsTo { return $this->belongsTo(LibraryCategory::class, 'library_category_id'); }
    public function copies(): HasMany { return $this->hasMany(BookCopy::class); }
}
