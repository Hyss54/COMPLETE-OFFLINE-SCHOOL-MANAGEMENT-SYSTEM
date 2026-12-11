<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancialPeriod extends Model
{
    protected $fillable = ['academic_year_id', 'term_id', 'name', 'start_date', 'end_date', 'is_closed', 'closed_by', 'closed_at'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'is_closed' => 'boolean', 'closed_at' => 'datetime'];
    }
}
