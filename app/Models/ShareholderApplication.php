<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ShareholderApplication extends Model
{
    protected $fillable = [
        'reference', 'shareholder_profile_id', 'applicant_name_snapshot', 'shareholder_number_snapshot',
        'department_id', 'shareholder_level_id', 'department_offering_id', 'allocation_rule_id',
        'terms_version_id', 'terms_version_snapshot', 'terms_sha256_snapshot', 'submission_key',
        'amount_kobo', 'currency', 'status', 'submitted_at',
    ];

    protected function casts(): array
    {
        return ['amount_kobo' => 'integer', 'submitted_at' => 'datetime'];
    }

    public function shareholderProfile(): BelongsTo
    {
        return $this->belongsTo(ShareholderProfile::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function shareholderLevel(): BelongsTo
    {
        return $this->belongsTo(ShareholderLevel::class);
    }

    public function departmentOffering(): BelongsTo
    {
        return $this->belongsTo(DepartmentOffering::class);
    }

    public function termsVersion(): BelongsTo
    {
        return $this->belongsTo(TermsVersion::class);
    }

    public function allocationRule(): BelongsTo
    {
        return $this->belongsTo(AllocationRule::class);
    }

    public function termsAcceptances(): HasMany
    {
        return $this->hasMany(TermsAcceptance::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(ApplicationStatusHistory::class);
    }

    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function ownershipApprovals(): HasMany
    {
        return $this->hasMany(OwnershipApproval::class);
    }

    public function ownershipRecord(): HasOne
    {
        return $this->hasOne(OwnershipRecord::class);
    }
}
