<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IdentityVerification extends Model
{
    protected $fillable = [
        'shareholder_profile_id', 'provider', 'provider_reference', 'verification_type',
        'status', 'consent_recorded_at', 'reviewed_at', 'reviewed_by', 'review_notes',
        'face_verification_status', 'face_verification_consent_at', 'face_verified_at',
    ];

    protected function casts(): array
    {
        return [
            'consent_recorded_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'face_verification_consent_at' => 'datetime',
            'face_verified_at' => 'datetime',
        ];
    }

    public function shareholderProfile(): BelongsTo
    {
        return $this->belongsTo(ShareholderProfile::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(IdentityDocument::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(IdentityVerificationStatusHistory::class);
    }
}
