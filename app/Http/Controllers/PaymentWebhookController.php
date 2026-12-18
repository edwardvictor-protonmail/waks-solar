<?php

namespace App\Http\Controllers;

use App\Exceptions\Payments\InvalidPaymentSignatureException;
use App\Exceptions\Payments\InvalidPaymentWebhookException;
use App\Exceptions\Payments\PaymentGatewayException;
use App\Exceptions\Payments\PaymentGatewayUnavailableException;
use App\Exceptions\Payments\PaymentProcessingConflictException;
use App\Services\Payments\PaymentWebhookProcessor;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentWebhookController extends Controller
{
    public function receive(
        Request $request,
        string $provider,
        PaymentWebhookProcessor $webhooks,
    ): JsonResponse {
        $rawPayload = $request->getContent();

        if (strlen($rawPayload) > 65_536) {
            return response()->json(['message' => 'Webhook payload is too large.'], 413);
        }

        try {
            $result = $webhooks->process(
                $provider,
                $rawPayload,
                $request->header('X-Payment-Signature'),
            );
        } catch (InvalidPaymentSignatureException) {
            return response()->json(['message' => 'Webhook signature verification failed.'], 401);
        } catch (InvalidPaymentWebhookException) {
            return response()->json(['message' => 'Webhook payload is invalid.'], 422);
        } catch (PaymentProcessingConflictException) {
            return response()->json(['message' => 'Webhook conflicts with the recorded transaction.'], 409);
        } catch (PaymentGatewayException|PaymentGatewayUnavailableException $exception) {
            Log::warning('Payment provider webhook verification failed.', [
                'provider' => $provider,
                'exception_type' => $exception::class,
            ]);

            return response()->json(['message' => 'Payment provider verification is unavailable.'], 503);
        } catch (ModelNotFoundException) {
            return response()->json(['message' => 'The payment reference was not found.'], 404);
        }

        return response()->json([
            'accepted' => true,
            'duplicate' => $result->duplicate,
        ]);
    }
}
