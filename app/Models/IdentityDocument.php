<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdentityDocument extends Model
{
    protected $hidden = ['storage_path', 'checksum_sha256'];

    protected $fillable = [
        'identity_verification_id', 'document_type', 'storage_disk', 'storage_path',
        'original_name', 'mime_type', 'size_bytes', 'checksum_sha256', 'retention_until', 'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'retention_until' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function identityVerification(): BelongsTo
    {
        return $this->belongsTo(IdentityVerification::class);
    }
}
