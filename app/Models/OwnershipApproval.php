<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OwnershipApproval extends Model
{
    protected $fillable = [
        'shareholder_application_id', 'allocation_rule_id', 'reviewed_by', 'decision',
        'allocation_rule_version_snapshot', 'allocation_rule_data_sha256_snapshot',
        'required_approvals_snapshot', 'ownership_units', 'ownership_percentage', 'reason', 'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'ownership_units' => 'decimal:8',
            'ownership_percentage' => 'decimal:8',
            'allocation_rule_version_snapshot' => 'integer',
            'required_approvals_snapshot' => 'integer',
            'decided_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(ShareholderApplication::class, 'shareholder_application_id');
    }

    public function allocationRule(): BelongsTo
    {
        return $this->belongsTo(AllocationRule::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function ownershipRecord(): HasOne
    {
        return $this->hasOne(OwnershipRecord::class);
    }
}
