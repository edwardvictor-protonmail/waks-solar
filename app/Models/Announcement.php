<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    protected $fillable = [
        'department_id', 'created_by', 'approved_by', 'title', 'body',
        'category', 'status', 'is_public', 'approved_at', 'published_at',
        'scheduled_for', 'notifications_sent_at', 'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
            'scheduled_for' => 'datetime',
            'notifications_sent_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopePubliclyPublished(Builder $query): Builder
    {
        return $query
            ->where('status', 'published')
            ->where('is_public', true)
            ->whereNotNull('approved_at')
            ->where('approved_at', '<=', now())
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
