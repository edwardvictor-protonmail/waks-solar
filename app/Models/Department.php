<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Department extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'status', 'funding_target_kobo', 'settings', 'is_published',
        'image_path', 'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'funding_target_kobo' => 'integer',
            'settings' => 'array',
            'is_published' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    public function managerAssignments(): HasMany
    {
        return $this->hasMany(DepartmentManagerAssignment::class);
    }

    public function offerings(): HasMany
    {
        return $this->hasMany(DepartmentOffering::class);
    }

    public function allocationRules(): HasMany
    {
        return $this->hasMany(AllocationRule::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(ShareholderApplication::class);
    }

    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(PaymentTransaction::class, ShareholderApplication::class);
    }

    public function ownershipRecords(): HasMany
    {
        return $this->hasMany(OwnershipRecord::class);
    }

    public function financialEntries(): HasMany
    {
        return $this->hasMany(FinancialEntry::class);
    }

    public function incomes(): HasManyThrough
    {
        return $this->hasManyThrough(DepartmentIncome::class, FinancialEntry::class);
    }

    public function expenses(): HasManyThrough
    {
        return $this->hasManyThrough(DepartmentExpense::class, FinancialEntry::class);
    }

    public function operatingCosts(): HasManyThrough
    {
        return $this->hasManyThrough(OperatingCost::class, FinancialEntry::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(FinancialReportPublication::class);
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(DistributionRecord::class);
    }

    public function distributionPolicies(): HasMany
    {
        return $this->hasMany(DistributionPolicy::class);
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }

    public function developmentUpdates(): HasMany
    {
        return $this->announcements()->where('category', 'development_update');
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }
}
