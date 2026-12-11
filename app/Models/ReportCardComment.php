<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportCardComment extends Model
{
    protected $fillable = ['report_card_id', 'author_role', 'comment', 'author_id'];

    public function reportCard(): BelongsTo { return $this->belongsTo(ReportCard::class); }
    public function author(): BelongsTo { return $this->belongsTo(User::class, 'author_id'); }
}
