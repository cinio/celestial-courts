<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Payments\PaymentGateway;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * PayMongo tells us about payments and refunds here. Unsigned or wrongly
 * signed calls get 401; events we don't use are acknowledged and ignored.
 */
class PayMongoWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentGateway $gateway, PaymentService $paymentService): JsonResponse
    {
        abort_unless($gateway->name() === 'paymongo', 404);

        $event = $gateway->parseWebhook($request);

        if ($event === null) {
            Log::warning('PayMongo webhook with a bad signature');

            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        if ($event['type'] === 'checkout_session.payment.paid' && $event['checkout_id'] && $event['payment_id']) {
            $payment = Payment::where('checkout_id', $event['checkout_id'])->first();

            if ($payment) {
                $paymentService->markPaid($payment, $event['payment_id'], $event['method'], $event['payload']);
            } else {
                Log::warning('PayMongo paid a checkout we do not know', ['checkout' => $event['checkout_id']]);
            }
        } elseif ($event['refund_id'] && $event['refund_status']) {
            $paymentService->refundUpdated($event['refund_id'], $event['refund_status']);
        }

        return response()->json(['message' => 'OK']);
    }
}
