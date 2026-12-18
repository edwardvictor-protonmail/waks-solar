<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancialReportPublication extends Model
{
    protected $fillable = [
        'department_id', 'published_by', 'title', 'period_start', 'period_end',
        'storage_disk', 'storage_path', 'status', 'approved_at', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(FinancialReportStatusHistory::class)->orderBy('changed_at')->orderBy('id');
    }

    public function scopePubliclyPublished(Builder $query): Builder
    {
        return $query
            ->where('status', 'published')
            ->whereNotNull('approved_at')
            ->where('approved_at', '<=', now())
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
