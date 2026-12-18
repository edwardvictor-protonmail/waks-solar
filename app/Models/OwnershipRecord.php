<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OwnershipRecord extends Model
{
    protected $fillable = [
        'shareholder_application_id', 'ownership_approval_id', 'shareholder_profile_id',
        'department_id', 'shareholder_level_id', 'contribution_amount_kobo', 'currency',
        'ownership_units', 'ownership_percentage', 'status', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'contribution_amount_kobo' => 'integer',
            'ownership_units' => 'decimal:8',
            'ownership_percentage' => 'decimal:8',
            'approved_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(ShareholderApplication::class, 'shareholder_application_id');
    }

    public function ownershipApproval(): BelongsTo
    {
        return $this->belongsTo(OwnershipApproval::class);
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

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }
}
