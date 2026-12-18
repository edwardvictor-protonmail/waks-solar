<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FinancialEntry extends Model
{
    protected $fillable = [
        'department_id', 'payment_transaction_id', 'reversal_of_id', 'recorded_by',
        'entry_type', 'direction', 'amount_kobo', 'currency', 'reference',
        'description', 'status', 'effective_at',
    ];

    protected function casts(): array
    {
        return ['amount_kobo' => 'integer', 'effective_at' => 'datetime'];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function paymentTransaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class);
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    public function reversals(): HasMany
    {
        return $this->hasMany(self::class, 'reversal_of_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function income(): HasOne
    {
        return $this->hasOne(DepartmentIncome::class);
    }

    public function expense(): HasOne
    {
        return $this->hasOne(DepartmentExpense::class);
    }

    public function operatingCost(): HasOne
    {
        return $this->hasOne(OperatingCost::class);
    }

    public function distribution(): HasOne
    {
        return $this->hasOne(DistributionRecord::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(FinancialEntryStatusHistory::class)->orderBy('changed_at')->orderBy('id');
    }
}
