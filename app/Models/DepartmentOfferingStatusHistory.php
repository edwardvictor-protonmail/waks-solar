<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepartmentOfferingStatusHistory extends Model
{
    protected $fillable = [
        'department_offering_id', 'changed_by', 'from_status', 'to_status',
        'from_public', 'to_public', 'reason', 'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'from_public' => 'boolean',
            'to_public' => 'boolean',
            'changed_at' => 'datetime',
        ];
    }

    public function offering(): BelongsTo
    {
        return $this->belongsTo(DepartmentOffering::class, 'department_offering_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
