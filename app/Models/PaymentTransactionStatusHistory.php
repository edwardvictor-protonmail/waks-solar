<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransactionStatusHistory extends Model
{
    protected $fillable = [
        'payment_transaction_id', 'payment_provider_event_id', 'changed_by',
        'from_status', 'to_status', 'source', 'note', 'changed_at',
    ];

    protected function casts(): array
    {
        return ['changed_at' => 'datetime'];
    }

    public function paymentTransaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class);
    }

    public function providerEvent(): BelongsTo
    {
        return $this->belongsTo(PaymentProviderEvent::class, 'payment_provider_event_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
