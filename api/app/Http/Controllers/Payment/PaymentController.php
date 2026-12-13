<?php

namespace App\Http\Controllers\Payment;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentController\PayRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Booking;
use App\Models\BookingSeries;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The customer pays online: open the checkout for a booking or a weekly
 * booking, then (back in the app) check the payment.
 */
class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService,
    ) {
    }

    public function payBooking(PayRequest $request, Booking $booking): JsonResponse
    {
        $this->authorize('pay', $booking);

        $payment = $this->paymentService->startForBooking($booking, $request->user(), $request->validated('return_url'));

        return ApiResponse::success('Open checkout_url to pay.', new PaymentResource($payment), 201);
    }

    public function paySeries(PayRequest $request, BookingSeries $series): JsonResponse
    {
        abort_unless((int) $series->user_id === (int) $request->user()->id, 403);

        $payment = $this->paymentService->startForSeries($series, $request->user(), $request->validated('return_url'));

        return ApiResponse::success('Open checkout_url to pay.', new PaymentResource($payment), 201);
    }

    public function show(Request $request, Payment $payment): JsonResponse
    {
        $this->authorizePayment($request, $payment);

        return ApiResponse::success('Payment retrieved successfully.', new PaymentResource($payment->load('transactions')));
    }

    /**
     * Back from the checkout page: ask the gateway whether it was paid.
     */
    public function refresh(Request $request, Payment $payment): JsonResponse
    {
        $this->authorizePayment($request, $payment);

        $payment = $this->paymentService->refresh($payment);

        return ApiResponse::success('Payment checked.', new PaymentResource($payment->load('transactions')));
    }

    private function authorizePayment(Request $request, Payment $payment): void
    {
        abort_unless((int) $payment->user_id === (int) $request->user()->id, 404);
    }
}
