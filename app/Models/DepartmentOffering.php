<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DepartmentOffering extends Model
{
    protected $fillable = [
        'department_id', 'shareholder_level_id', 'version', 'amount_kobo', 'currency',
        'terms_version_id', 'allocation_rule_id', 'status', 'is_public', 'approved_by', 'approved_at', 'starts_at', 'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'amount_kobo' => 'integer',
            'is_public' => 'boolean',
            'approved_at' => 'datetime',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function shareholderLevel(): BelongsTo
    {
        return $this->belongsTo(ShareholderLevel::class);
    }

    public function termsVersion(): BelongsTo
    {
        return $this->belongsTo(TermsVersion::class);
    }

    public function allocationRule(): BelongsTo
    {
        return $this->belongsTo(AllocationRule::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(ShareholderApplication::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(DepartmentOfferingStatusHistory::class)->orderBy('changed_at')->orderBy('id');
    }

    public function scopePubliclyAvailable(Builder $query): Builder
    {
        return $query
            ->where('status', 'approved')
            ->where('is_public', true)
            ->whereNotNull('approved_at')
            ->where('approved_at', '<=', now())
            ->whereNotNull('terms_version_id')
            ->whereNotNull('allocation_rule_id')
            ->whereHas('shareholderLevel', function (Builder $query): void {
                $query->where('is_enabled', true)
                    ->whereColumn('department_offerings.amount_kobo', 'shareholder_levels.amount_kobo')
                    ->whereColumn('department_offerings.currency', 'shareholder_levels.currency');
            })
            ->whereHas('termsVersion', function (Builder $query): void {
                $query->where('status', 'approved')
                    ->whereNotNull('approved_at')
                    ->where('approved_at', '<=', now())
                    ->whereNotNull('effective_at')
                    ->where('effective_at', '<=', now());
            })
            ->whereHas('allocationRule', function (Builder $query): void {
                $query->whereColumn('allocation_rules.department_id', 'department_offerings.department_id')
                    ->where('status', 'approved')
                    ->whereNotNull('effective_at')
                    ->where('effective_at', '<=', now())
                    ->whereHas('currentApproval', function (Builder $query): void {
                        $query->where('decision', 'approved')
                            ->whereNotNull('decided_at')
                            ->where('decided_at', '<=', now());
                    });
            })
            ->where(function (Builder $query): void {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function (Builder $query): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            });
    }
}
