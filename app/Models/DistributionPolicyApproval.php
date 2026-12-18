<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DistributionPolicyApproval extends Model
{
    protected $fillable = [
        'distribution_policy_id', 'reviewed_by', 'decision', 'reason', 'decided_at',
    ];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(DistributionPolicy::class, 'distribution_policy_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
