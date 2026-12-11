<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollRecord extends Model
{
    protected $fillable = ['staff_id', 'pay_month', 'pay_year', 'basic_salary', 'allowances', 'deductions', 'net_salary', 'status', 'approved_by'];

    protected function casts(): array
    {
        return ['basic_salary' => 'decimal:2', 'allowances' => 'decimal:2', 'deductions' => 'decimal:2', 'net_salary' => 'decimal:2'];
    }

    public function staff(): BelongsTo { return $this->belongsTo(Staff::class); }
}
