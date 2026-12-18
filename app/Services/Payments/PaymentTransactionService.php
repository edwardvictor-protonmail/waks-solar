<?php

namespace App\Services\Payments;

use App\Contracts\Payments\PaymentGateway;
use App\Enums\PaymentMethod;
use App\Enums\PaymentTransactionStatus;
use App\Enums\ShareholderApplicationStatus;
use App\Exceptions\Payments\PaymentGatewayUnavailableException;
use App\Models\PaymentTransaction;
use App\Models\ShareholderApplication;
use App\Models\User;
use App\Services\ShareholderNotificationDelivery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentTransactionService
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly PaymentTransactionStatusService $statuses,
    ) {}

    public function startSandboxTransaction(
        ShareholderApplication $application,
        User $actor,
    ): PaymentTransaction {
        if (! app()->environment(['local', 'testing'])
            || ! config('payments.sandbox.enabled')
            || ! is_string(config('payments.sandbox.webhook_secret'))
            || strlen(config('payments.sandbox.webhook_secret')) < 32
            || ! $this->gateway->isSandbox()
            || $this->gateway->name() !== 'sandbox') {
            throw new PaymentGatewayUnavailableException('Sandbox payment simulation is not enabled.');
        }

        return DB::transaction(function () use ($application, $actor): PaymentTransaction {
            $lockedApplication = ShareholderApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->getKey());
            $existing = $lockedApplication->paymentTransactions()
                ->whereIn('status', [
                    PaymentTransactionStatus::PENDING->value,
                    PaymentTransactionStatus::SUCCESSFUL->value,
                    PaymentTransactionStatus::UNDER_REVIEW->value,
                    'confirmed',
                ])
                ->latest()
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            if ($lockedApplication->status !== ShareholderApplicationStatus::AWAITING_PAYMENT) {
                throw ValidationException::withMessages([
                    'payment' => 'This application is not waiting for a payment transaction.',
                ]);
            }

            $transaction = PaymentTransaction::create([
                'shareholder_application_id' => $lockedApplication->id,
                'reference' => 'PAY-'.Str::upper((string) Str::ulid()),
                'amount_kobo' => $lockedApplication->amount_kobo,
                'currency' => $lockedApplication->currency,
                'provider' => $this->gateway->name(),
                'payment_method' => PaymentMethod::SANDBOX->value,
                'status' => PaymentTransactionStatus::PENDING->value,
                'reconciliation_status' => 'pending',
            ]);

            $initiation = $this->gateway->initiate($transaction);

            if ($initiation->paymentMethod !== PaymentMethod::SANDBOX->value) {
                throw new PaymentGatewayUnavailableException('The sandbox adapter returned an unsupported payment method.');
            }

            $transaction->update([
                'provider_reference' => $initiation->providerReference,
                'payment_method' => $initiation->paymentMethod,
            ]);
            $this->statuses->recordCreated($transaction, $actor);
            $shareholder = $lockedApplication->shareholderProfile()->with('user')->firstOrFail();
            app(ShareholderNotificationDelivery::class)->notify(
                $shareholder->user,
                'Payment started',
                'A payment transaction was started for your application.',
                ['type' => 'application', 'reference' => $lockedApplication->reference],
            );

            return $transaction->refresh();
        });
    }
}
