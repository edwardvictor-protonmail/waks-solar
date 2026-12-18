<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AllocationRule extends Model
{
    protected $fillable = [
        'department_id', 'version', 'name', 'description', 'rule_data', 'status', 'created_by', 'effective_at',
    ];

    protected function casts(): array
    {
        return ['version' => 'integer', 'rule_data' => 'array', 'effective_at' => 'datetime'];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(AllocationRuleApproval::class);
    }

    public function currentApproval(): HasOne
    {
        return $this->hasOne(AllocationRuleApproval::class)->latestOfMany();
    }

    public function isCurrentlyApproved(): bool
    {
        $approval = $this->currentApproval;

        return $this->status === 'approved'
            && $this->effective_at !== null
            && $this->effective_at->lte(now())
            && $approval !== null
            && $approval->decision === 'approved'
            && $approval->reviewed_by !== null
            && $approval->decided_at !== null
            && $approval->decided_at->lte(now());
    }

    public function ownershipApprovals(): HasMany
    {
        return $this->hasMany(OwnershipApproval::class);
    }
}
