<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhoneOtpChallenge extends Model
{
    protected $hidden = ['code_hash'];

    protected $fillable = [
        'shareholder_profile_id', 'phone_number', 'code_hash', 'provider',
        'attempts', 'max_attempts', 'expires_at', 'sent_at', 'consumed_at',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'max_attempts' => 'integer',
            'expires_at' => 'datetime',
            'sent_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    public function shareholderProfile(): BelongsTo
    {
        return $this->belongsTo(ShareholderProfile::class);
    }
}
