<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DistributionStatusHistory extends Model
{
    protected $fillable = [
        'distribution_record_id', 'changed_by', 'from_status', 'to_status', 'reason', 'changed_at',
    ];

    protected function casts(): array
    {
        return ['changed_at' => 'datetime'];
    }

    public function distributionRecord(): BelongsTo
    {
        return $this->belongsTo(DistributionRecord::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
