<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TermsAcceptance extends Model
{
    protected $fillable = [
        'shareholder_application_id', 'user_id', 'terms_version_id',
        'version_snapshot', 'content_sha256_snapshot', 'content_snapshot', 'accepted_at', 'ip_address',
    ];

    protected function casts(): array
    {
        return ['accepted_at' => 'datetime'];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(ShareholderApplication::class, 'shareholder_application_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function termsVersion(): BelongsTo
    {
        return $this->belongsTo(TermsVersion::class);
    }
}
