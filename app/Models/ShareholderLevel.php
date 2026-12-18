<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShareholderLevel extends Model
{
    protected $fillable = ['code', 'name', 'amount_kobo', 'currency', 'is_enabled'];

    protected function casts(): array
    {
        return ['amount_kobo' => 'integer', 'is_enabled' => 'boolean'];
    }

    public function offerings(): HasMany
    {
        return $this->hasMany(DepartmentOffering::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(ShareholderApplication::class);
    }

    public function ownershipRecords(): HasMany
    {
        return $this->hasMany(OwnershipRecord::class);
    }

    public function changeHistory(): HasMany
    {
        return $this->hasMany(ShareholderLevelChangeHistory::class)->orderBy('changed_at')->orderBy('id');
    }
}
