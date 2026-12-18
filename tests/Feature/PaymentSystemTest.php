<?php

namespace Tests\Feature;

use App\Contracts\Payments\PaymentGateway;
use App\Contracts\Payments\SandboxPaymentSimulator;
use App\Data\Payments\PaymentWebhook;
use App\Data\Payments\SignedPaymentWebhook;
use App\Enums\PaymentTransactionStatus;
use App\Enums\ShareholderApplicationStatus;
use App\Exceptions\Payments\PaymentGatewayException;
use App\Models\Department;
use App\Models\PaymentProviderEvent;
use App\Models\PaymentReconciliation;
use App\Models\PaymentTransaction;
use App\Models\ShareholderApplication;
use App\Models\ShareholderLevel;
use App\Models\User;
use App\Services\Payments\PaymentWebhookProcessor;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class PaymentSystemTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'payments.provider' => 'sandbox',
            'payments.collection_enabled' => false,
            'payments.sandbox.enabled' => true,
            'payments.sandbox.webhook_secret' => str_repeat('sandbox-secret-', 3),
        ]);
    }

    public function test_sandbox_start_is_idempotent_and_displays_only_mock_transactions(): void
    {
        [$user, $application] = $this->awaitingPaymentApplication();
        $route = route('payments.start', $application->reference);

        $this->actingAs($user)
            ->post($route)
            ->assertRedirect(route('applications.show', $application->reference));
        $transaction = PaymentTransaction::query()->sole();

        $this->assertSame('sandbox', $transaction->provider);
        $this->assertSame('sandbox', $transaction->payment_method);
        $this->assertSame(PaymentTransactionStatus::PENDING->value, $transaction->status);
        $this->assertSame($application->amount_kobo, $transaction->amount_kobo);
        $this->assertSame($application->currency, $transaction->currency);
        $this->assertSame(1, $transaction->statusHistory()->count());

        $this->actingAs($user)
            ->post($route)
            ->assertRedirect(route('applications.show', $application->reference));
        $this->assertSame(1, PaymentTransaction::count());

        $this->actingAs($user)
            ->get(route('applications.show', $application->reference))
            ->assertOk()
            ->assertSee('Sandbox provider')
            ->assertSee('Sandbox simulation only')
            ->assertSee('no real money was collected')
            ->assertDontSee('card_number');
    }

    public function test_signed_success_webhook_is_idempotent_and_moves_application_to_admin_review_only(): void
    {
        [$user, $application] = $this->awaitingPaymentApplication();
        $transaction = $this->startSandboxPayment($user, $application);
        $webhook = app(SandboxPaymentSimulator::class)->simulate(
            $transaction,
            PaymentTransactionStatus::SUCCESSFUL,
        );

        $this->postWebhook($webhook)->assertOk()->assertJson([
            'accepted' => true,
            'duplicate' => false,
        ]);
        $this->postWebhook($webhook)->assertOk()->assertJson([
            'accepted' => true,
            'duplicate' => true,
        ]);

        $transaction->refresh();
        $application->refresh();
        $this->assertSame(PaymentTransactionStatus::SUCCESSFUL->value, $transaction->status);
        $this->assertNotNull($transaction->verified_at);
        $this->assertNotNull($transaction->confirmed_at);
        $this->assertSame(ShareholderApplicationStatus::AWAITING_ADMIN_REVIEW, $application->status);
        $this->assertSame(1, PaymentProviderEvent::count());
        $this->assertSame(2, $transaction->statusHistory()->count());
        $this->assertSame('pending', $transaction->statusHistory()->get()->last()->from_status);
        $this->assertTrue((bool) PaymentProviderEvent::sole()->signature_verified);
        $this->assertSame([
            'transaction_reference',
            'provider_reference',
            'reported_status',
            'amount_kobo',
            'currency',
            'provider_verified',
            'verified_status',
            'verified_amount_kobo',
            'verified_currency',
            'verification_matches',
            'review_reason',
        ], array_keys(PaymentProviderEvent::sole()->safe_metadata));
        $this->assertNotContains('card_number', Schema::getColumnListing('payment_transactions'));
        $this->assertNull($application->ownershipRecord);
        $this->assertSame('pending', $transaction->reconciliation_status);
    }

    public function test_only_the_application_owner_can_submit_a_sandbox_simulation(): void
    {
        [$user, $application] = $this->awaitingPaymentApplication();
        $transaction = $this->startSandboxPayment($user, $application);
        $otherUser = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($otherUser)
            ->post(route('payments.sandbox.simulate', [
                'payment' => $transaction->reference,
                'outcome' => 'successful',
            ]))
            ->assertNotFound();

        $this->actingAs($user)
            ->post(route('payments.sandbox.simulate', [
                'payment' => $transaction->reference,
                'outcome' => 'successful',
            ]))
            ->assertRedirect(route('applications.show', $application->reference));

        $this->assertSame(PaymentTransactionStatus::SUCCESSFUL->value, $transaction->fresh()->status);
        $this->assertSame(ShareholderApplicationStatus::AWAITING_ADMIN_REVIEW, $application->fresh()->status);
    }

    public function test_invalid_signature_is_rejected_without_recording_an_event_or_changing_status(): void
    {
        [$user, $application] = $this->awaitingPaymentApplication();
        $transaction = $this->startSandboxPayment($user, $application);
        $webhook = app(SandboxPaymentSimulator::class)->simulate(
            $transaction,
            PaymentTransactionStatus::SUCCESSFUL,
        );

        $this->call(
            'POST',
            route('payments.webhooks.receive', 'sandbox'),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYMENT_SIGNATURE' => str_repeat('0', 64)],
            $webhook->payload,
        )->assertUnauthorized();

        $this->assertSame(0, PaymentProviderEvent::count());
        $this->assertSame(PaymentTransactionStatus::PENDING->value, $transaction->fresh()->status);
    }

    public function test_payment_for_a_cancelled_application_is_quarantined_for_review(): void
    {
        [$user, $application] = $this->awaitingPaymentApplication();
        $transaction = $this->startSandboxPayment($user, $application);

        $this->actingAs($user)
            ->post(route('applications.cancel', $application->reference))
            ->assertRedirect(route('applications.show', $application->reference));

        $webhook = app(SandboxPaymentSimulator::class)->simulate(
            $transaction,
            PaymentTransactionStatus::SUCCESSFUL,
        );
        app(PaymentWebhookProcessor::class)->process('sandbox', $webhook->payload, $webhook->signature);

        $this->assertSame(PaymentTransactionStatus::UNDER_REVIEW->value, $transaction->fresh()->status);
        $this->assertSame(ShareholderApplicationStatus::CANCELLED, $application->fresh()->status);
    }

    public function test_later_success_event_does_not_erase_reconciliation_history(): void
    {
        [$user, $application] = $this->awaitingPaymentApplication();
        $transaction = $this->startSandboxPayment($user, $application);
        $firstSuccess = app(SandboxPaymentSimulator::class)->simulate(
            $transaction,
            PaymentTransactionStatus::SUCCESSFUL,
        );
        app(PaymentWebhookProcessor::class)->process('sandbox', $firstSuccess->payload, $firstSuccess->signature);

        $verifiedAt = $transaction->fresh()->verified_at;
        $transaction->update(['reconciliation_status' => 'reconciled']);
        PaymentReconciliation::create([
            'payment_transaction_id' => $transaction->id,
            'status' => 'reconciled',
            'reconciled_at' => now(),
        ]);

        $secondSuccess = app(SandboxPaymentSimulator::class)->simulate(
            $transaction->fresh(),
            PaymentTransactionStatus::SUCCESSFUL,
        );
        app(PaymentWebhookProcessor::class)->process('sandbox', $secondSuccess->payload, $secondSuccess->signature);

        $this->assertSame('reconciled', $transaction->fresh()->reconciliation_status);
        $this->assertEquals($verifiedAt, $transaction->fresh()->verified_at);
        $this->assertSame(1, $transaction->reconciliations()->count());
    }

    public function test_amount_and_currency_mismatches_are_quarantined_for_review(): void
    {
        [$user, $application] = $this->awaitingPaymentApplication();
        $transaction = $this->startSandboxPayment($user, $application);
        $amountMismatch = $this->signedWebhook($transaction, [
            'event_reference' => 'SBX-EVT-AMOUNT-'.Str::upper(Str::random(8)),
            'amount_kobo' => $transaction->amount_kobo + 1,
        ]);

        app(PaymentWebhookProcessor::class)->process('sandbox', $amountMismatch->payload, $amountMismatch->signature);

        $this->assertSame(PaymentTransactionStatus::UNDER_REVIEW->value, $transaction->fresh()->status);
        $this->assertSame(ShareholderApplicationStatus::AWAITING_PAYMENT, $application->fresh()->status);
        $this->assertSame('review_required', $transaction->fresh()->reconciliation_status);
        $this->assertSame('amount_mismatch', PaymentProviderEvent::query()->sole()->safe_metadata['review_reason']);

        [$secondUser, $secondApplication] = $this->awaitingPaymentApplication();
        $secondTransaction = $this->startSandboxPayment($secondUser, $secondApplication);
        $currencyMismatch = $this->signedWebhook($secondTransaction, [
            'event_reference' => 'SBX-EVT-CURRENCY-'.Str::upper(Str::random(8)),
            'currency' => 'USD',
        ]);

        app(PaymentWebhookProcessor::class)->process('sandbox', $currencyMismatch->payload, $currencyMismatch->signature);

        $this->assertSame(PaymentTransactionStatus::UNDER_REVIEW->value, $secondTransaction->fresh()->status);
        $this->assertSame(ShareholderApplicationStatus::AWAITING_PAYMENT, $secondApplication->fresh()->status);
        $this->assertSame(2, PaymentProviderEvent::count());
    }

    public function test_signed_unknown_transaction_reference_is_rejected_without_an_event(): void
    {
        [$user, $application] = $this->awaitingPaymentApplication();
        $transaction = $this->startSandboxPayment($user, $application);
        $webhook = $this->signedWebhook($transaction, [
            'event_reference' => 'SBX-EVT-UNKNOWN-'.Str::upper(Str::random(8)),
            'transaction_reference' => 'PAY-UNKNOWN-REFERENCE',
        ]);

        $this->postWebhook($webhook)->assertNotFound();
        $this->assertSame(0, PaymentProviderEvent::count());
        $this->assertSame(PaymentTransactionStatus::PENDING->value, $transaction->fresh()->status);
    }

    public function test_refunds_and_reversals_are_historic_transaction_states_not_ownership_changes(): void
    {
        foreach ([
            PaymentTransactionStatus::REFUNDED,
            PaymentTransactionStatus::REVERSED,
        ] as $outcome) {
            [$user, $application] = $this->awaitingPaymentApplication();
            $transaction = $this->startSandboxPayment($user, $application);
            $success = app(SandboxPaymentSimulator::class)->simulate(
                $transaction,
                PaymentTransactionStatus::SUCCESSFUL,
            );
            app(PaymentWebhookProcessor::class)->process('sandbox', $success->payload, $success->signature);

            $refundOrReversal = app(SandboxPaymentSimulator::class)->simulate($transaction->fresh(), $outcome);
            app(PaymentWebhookProcessor::class)->process(
                'sandbox',
                $refundOrReversal->payload,
                $refundOrReversal->signature,
            );

            $this->assertSame($outcome->value, $transaction->fresh()->status);
            $this->assertSame(ShareholderApplicationStatus::AWAITING_ADMIN_REVIEW, $application->fresh()->status);
            $this->assertNull($application->fresh()->ownershipRecord);
            $this->assertSame(3, $transaction->statusHistory()->count());
        }
    }

    public function test_provider_verification_errors_leave_the_event_retryable_and_transaction_pending(): void
    {
        [, $application] = $this->awaitingPaymentApplication();
        $transaction = PaymentTransaction::create([
            'shareholder_application_id' => $application->id,
            'reference' => 'PAY-ERROR-'.Str::upper((string) Str::ulid()),
            'amount_kobo' => $application->amount_kobo,
            'currency' => $application->currency,
            'provider' => 'gateway-test',
            'provider_reference' => 'provider-error-ref',
            'payment_method' => 'unknown',
            'status' => PaymentTransactionStatus::PENDING->value,
        ]);
        $webhook = new PaymentWebhook(
            eventReference: 'provider-error-event',
            transactionReference: $transaction->reference,
            providerReference: $transaction->provider_reference,
            status: PaymentTransactionStatus::SUCCESSFUL,
            amountKobo: $transaction->amount_kobo,
            currency: $transaction->currency,
        );
        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('name')->andReturn('gateway-test');
        $gateway->shouldReceive('isSandbox')->andReturn(false);
        $gateway->shouldReceive('verifyWebhook')->once()->with('signed-payload', 'signature')->andReturn(true);
        $gateway->shouldReceive('parseWebhook')->once()->with('signed-payload')->andReturn($webhook);
        $gateway->shouldReceive('verifyPayment')
            ->once()
            ->with($webhook)
            ->andThrow(new PaymentGatewayException('Verification service unavailable.'));
        $this->app->instance(PaymentGateway::class, $gateway);

        $this->call(
            'POST',
            route('payments.webhooks.receive', 'gateway-test'),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYMENT_SIGNATURE' => 'signature'],
            'signed-payload',
        )->assertStatus(503);

        $this->assertSame(PaymentTransactionStatus::PENDING->value, $transaction->fresh()->status);
        $this->assertSame(0, PaymentProviderEvent::count());
    }

    public function test_unconfigured_sandbox_and_live_collection_remain_disabled(): void
    {
        [$user, $application] = $this->awaitingPaymentApplication();
        config(['payments.sandbox.enabled' => false]);

        $this->actingAs($user)
            ->from(route('applications.show', $application->reference))
            ->post(route('payments.start', $application->reference))
            ->assertRedirect(route('applications.show', $application->reference))
            ->assertSessionHasErrors('payment');

        $this->assertSame(0, PaymentTransaction::count());
        $this->assertFalse((bool) config('payments.collection_enabled'));
    }

    private function awaitingPaymentApplication(): array
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $profile = $user->shareholderProfile()->create([
            'shareholder_number' => 'WS-'.Str::upper((string) Str::ulid()),
            'phone_number' => '+234'.random_int(700_000_000, 999_999_999),
            'status' => 'pending',
        ]);
        $department = Department::create([
            'name' => 'Payment Test Department '.Str::upper(Str::random(6)),
            'slug' => 'payment-test-'.Str::lower(Str::random(8)),
            'description' => 'Payment workflow test department.',
            'status' => 'active',
            'is_published' => true,
        ]);
        $level = ShareholderLevel::create([
            'code' => 'pay-'.Str::lower(Str::random(8)),
            'name' => 'Payment Test Level '.Str::upper(Str::random(6)),
            'amount_kobo' => 5_000_000,
            'currency' => 'NGN',
            'is_enabled' => true,
        ]);
        $application = ShareholderApplication::create([
            'reference' => 'WSA-'.Str::upper((string) Str::ulid()),
            'shareholder_profile_id' => $profile->id,
            'applicant_name_snapshot' => $user->name,
            'shareholder_number_snapshot' => $profile->shareholder_number,
            'department_id' => $department->id,
            'shareholder_level_id' => $level->id,
            'amount_kobo' => $level->amount_kobo,
            'currency' => $level->currency,
            'status' => ShareholderApplicationStatus::AWAITING_PAYMENT,
            'submitted_at' => now(),
        ]);

        return [$user, $application];
    }

    private function startSandboxPayment(User $user, ShareholderApplication $application): PaymentTransaction
    {
        $this->actingAs($user)
            ->post(route('payments.start', $application->reference))
            ->assertRedirect(route('applications.show', $application->reference));

        return $application->paymentTransactions()->sole();
    }

    private function signedWebhook(PaymentTransaction $transaction, array $overrides = []): SignedPaymentWebhook
    {
        $payload = array_merge([
            'event_reference' => 'SBX-EVT-'.Str::upper((string) Str::ulid()),
            'transaction_reference' => $transaction->reference,
            'provider_reference' => $transaction->provider_reference,
            'status' => PaymentTransactionStatus::SUCCESSFUL->value,
            'amount_kobo' => $transaction->amount_kobo,
            'currency' => $transaction->currency,
        ], $overrides);
        $rawPayload = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $secret = config('payments.sandbox.webhook_secret');

        return new SignedPaymentWebhook(
            payload: $rawPayload,
            signature: hash_hmac('sha256', $rawPayload, $secret),
        );
    }

    private function postWebhook(SignedPaymentWebhook $webhook)
    {
        return $this->call(
            'POST',
            route('payments.webhooks.receive', 'sandbox'),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYMENT_SIGNATURE' => $webhook->signature],
            $webhook->payload,
        );
    }
}
