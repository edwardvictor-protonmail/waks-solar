<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentProviderEvent extends Model
{
    protected $fillable = [
        'payment_transaction_id', 'provider', 'event_reference', 'event_type',
        'signature_verified', 'safe_metadata', 'received_at',
    ];

    protected function casts(): array
    {
        return [
            'signature_verified' => 'boolean',
            'safe_metadata' => 'array',
            'received_at' => 'datetime',
        ];
    }

    public function paymentTransaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(PaymentTransactionStatusHistory::class, 'payment_provider_event_id');
    }
}
