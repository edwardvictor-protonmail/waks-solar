<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TermsVersion extends Model
{
    protected $fillable = [
        'terms_type', 'version', 'content', 'content_sha256', 'status',
        'approved_by', 'approved_at', 'effective_at',
    ];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime', 'effective_at' => 'datetime'];
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function offerings(): HasMany
    {
        return $this->hasMany(DepartmentOffering::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(ShareholderApplication::class);
    }

    public function acceptances(): HasMany
    {
        return $this->hasMany(TermsAcceptance::class);
    }

    public function hasValidContentDigest(): bool
    {
        return hash_equals($this->content_sha256, hash('sha256', $this->content));
    }
}
