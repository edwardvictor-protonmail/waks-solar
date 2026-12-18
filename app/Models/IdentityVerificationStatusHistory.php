<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdentityVerificationStatusHistory extends Model
{
    protected $fillable = [
        'identity_verification_id', 'changed_by', 'from_status', 'to_status', 'notes', 'changed_at',
    ];

    protected function casts(): array
    {
        return ['changed_at' => 'datetime'];
    }

    public function identityVerification(): BelongsTo
    {
        return $this->belongsTo(IdentityVerification::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
