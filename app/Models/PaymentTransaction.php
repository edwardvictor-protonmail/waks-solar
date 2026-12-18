<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PaymentTransaction extends Model
{
    protected $fillable = [
        'shareholder_application_id', 'reference', 'amount_kobo', 'currency', 'provider',
        'provider_reference', 'payment_method', 'status', 'reconciliation_status', 'confirmed_at', 'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_kobo' => 'integer',
            'confirmed_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(ShareholderApplication::class, 'shareholder_application_id');
    }

    public function providerEvents(): HasMany
    {
        return $this->hasMany(PaymentProviderEvent::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(PaymentTransactionStatusHistory::class)->orderBy('changed_at')->orderBy('id');
    }

    public function reconciliations(): HasMany
    {
        return $this->hasMany(PaymentReconciliation::class);
    }

    public function financialEntry(): HasOne
    {
        return $this->hasOne(FinancialEntry::class);
    }
}
