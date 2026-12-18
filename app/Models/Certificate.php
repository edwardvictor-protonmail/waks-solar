<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Certificate extends Model
{
    protected $fillable = [
        'ownership_record_id', 'certificate_number', 'verification_token_hash',
        'document_path', 'status', 'issued_by', 'issued_at', 'revoked_at',
        'replacement_of_certificate_id', 'replacement_reason',
    ];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function ownershipRecord(): BelongsTo
    {
        return $this->belongsTo(OwnershipRecord::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(CertificateStatusHistory::class)->orderBy('changed_at')->orderBy('id');
    }

    public function replacedCertificate(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replacement_of_certificate_id');
    }

    public function replacements(): HasMany
    {
        return $this->hasMany(self::class, 'replacement_of_certificate_id');
    }
}
