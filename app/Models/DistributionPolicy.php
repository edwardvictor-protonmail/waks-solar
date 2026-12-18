<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DistributionPolicy extends Model
{
    protected $fillable = [
        'department_id', 'version', 'title', 'policy_text', 'status', 'created_by', 'effective_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'effective_at' => 'datetime',
        ];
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
        return $this->hasMany(DistributionPolicyApproval::class);
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(DistributionRecord::class);
    }

    public function scopeCurrentlyApproved(Builder $query): Builder
    {
        return $query
            ->where('status', 'approved')
            ->whereNotNull('effective_at')
            ->where('effective_at', '<=', now())
            ->whereHas('approvals', fn (Builder $approvalQuery) => $approvalQuery
                ->where('decision', 'approved')
                ->whereNotNull('reviewed_by'));
    }
}
