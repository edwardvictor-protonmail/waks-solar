<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShareholderProfile extends Model
{
    protected $fillable = [
        'user_id', 'shareholder_number', 'verified_person_key', 'phone_number', 'residential_address',
        'date_of_birth', 'profile_photo_path', 'transaction_pin_hash', 'status', 'phone_verified_at',
    ];

    protected $hidden = ['transaction_pin_hash', 'verified_person_key'];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'phone_verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function identityVerifications(): HasMany
    {
        return $this->hasMany(IdentityVerification::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(ShareholderAccountStatusHistory::class)->orderBy('changed_at')->orderBy('id');
    }

    public function phoneOtpChallenges(): HasMany
    {
        return $this->hasMany(PhoneOtpChallenge::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(ShareholderApplication::class);
    }

    public function ownershipRecords(): HasMany
    {
        return $this->hasMany(OwnershipRecord::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasManyThrough(Certificate::class, OwnershipRecord::class);
    }
}
