<?php

namespace App\Contracts\Payments;

use App\Data\Payments\SignedPaymentWebhook;
use App\Enums\PaymentTransactionStatus;
use App\Models\PaymentTransaction;

interface SandboxPaymentSimulator
{
    public function simulate(
        PaymentTransaction $transaction,
        PaymentTransactionStatus $outcome,
    ): SignedPaymentWebhook;
}
