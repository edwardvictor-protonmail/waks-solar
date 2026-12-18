<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShareholderAccountStatusHistory extends Model
{
    protected $fillable = [
        'shareholder_profile_id', 'changed_by', 'from_status', 'to_status', 'reason', 'changed_at',
    ];

    protected function casts(): array
    {
        return ['changed_at' => 'datetime'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(ShareholderProfile::class, 'shareholder_profile_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
