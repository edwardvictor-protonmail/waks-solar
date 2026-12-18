<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShareholderLevelChangeHistory extends Model
{
    protected $fillable = [
        'shareholder_level_id', 'changed_by', 'from_amount_kobo', 'to_amount_kobo',
        'from_enabled', 'to_enabled', 'reason', 'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'from_amount_kobo' => 'integer',
            'to_amount_kobo' => 'integer',
            'from_enabled' => 'boolean',
            'to_enabled' => 'boolean',
            'changed_at' => 'datetime',
        ];
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(ShareholderLevel::class, 'shareholder_level_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
