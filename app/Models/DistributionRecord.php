<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DistributionRecord extends Model
{
    protected $fillable = [
        'department_id', 'distribution_policy_id', 'financial_entry_id', 'approved_by', 'reference',
        'status', 'approval_basis', 'approved_at', 'distributed_at',
    ];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime', 'distributed_at' => 'datetime'];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function financialEntry(): BelongsTo
    {
        return $this->belongsTo(FinancialEntry::class);
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(DistributionPolicy::class, 'distribution_policy_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(DistributionStatusHistory::class)->orderBy('changed_at')->orderBy('id');
    }
}
