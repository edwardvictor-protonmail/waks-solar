<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepartmentIncome extends Model
{
    protected $table = 'department_income';

    protected $fillable = ['financial_entry_id', 'income_category', 'source_reference'];

    public function financialEntry(): BelongsTo
    {
        return $this->belongsTo(FinancialEntry::class);
    }
}
