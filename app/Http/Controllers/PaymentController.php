<?php

namespace App\Http\Controllers;

use App\Contracts\Payments\SandboxPaymentSimulator;
use App\Enums\PaymentTransactionStatus;
use App\Exceptions\Payments\PaymentGatewayUnavailableException;
use App\Models\PaymentTransaction;
use App\Services\Payments\PaymentTransactionService;
use App\Services\Payments\PaymentWebhookProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function start(
        Request $request,
        string $reference,
        PaymentTransactionService $payments,
    ): RedirectResponse {
        $profile = $request->user()->shareholderProfile()->firstOrFail();
        $application = $profile->applications()->where('reference', $reference)->firstOrFail();

        try {
            $transaction = $payments->startSandboxTransaction($application, $request->user());
        } catch (PaymentGatewayUnavailableException $exception) {
            return back()->withErrors(['payment' => $exception->getMessage()]);
        }

        return redirect()
            ->route('applications.show', $application->reference)
            ->with('status', 'Sandbox transaction '.$transaction->reference.' started. No real money was collected.');
    }

    public function simulate(
        Request $request,
        PaymentTransaction $payment,
        string $outcome,
        PaymentWebhookProcessor $webhooks,
    ): RedirectResponse {
        abort_unless(
            app()->environment(['local', 'testing'])
                && config('payments.provider') === 'sandbox'
                && config('payments.sandbox.enabled')
                && $payment->provider === 'sandbox',
            404,
        );

        $profile = $request->user()->shareholderProfile()->firstOrFail();
        $application = $profile->applications()->whereKey($payment->shareholder_application_id)->firstOrFail();
        $status = PaymentTransactionStatus::tryFrom($outcome);

        if (! in_array($status, [
            PaymentTransactionStatus::SUCCESSFUL,
            PaymentTransactionStatus::FAILED,
        ], true)) {
            throw ValidationException::withMessages([
                'payment' => 'Choose a supported sandbox outcome.',
            ]);
        }

        $simulator = app(SandboxPaymentSimulator::class);
        $signedWebhook = $simulator->simulate($payment, $status);
        $webhooks->process('sandbox', $signedWebhook->payload, $signedWebhook->signature);

        return redirect()
            ->route('applications.show', $application->reference)
            ->with('status', 'Sandbox outcome simulated. No real money was collected.');
    }
}
