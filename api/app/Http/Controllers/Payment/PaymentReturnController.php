<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentController\PayRequest;
use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * The gateway's checkout sends the browser here when the customer paid or
 * gave up (signed URL). Pass them on to the app, which then checks the
 * payment; without an app address, show a "you can close this" page.
 */
class PaymentReturnController extends Controller
{
    public function __invoke(Request $request, Payment $payment)
    {
        $result = $request->query('result') === 'paid' ? 'paid' : 'cancelled';

        if ($payment->return_url && PayRequest::allowedReturnUrl($payment->return_url)) {
            $separator = str_contains($payment->return_url, '?') ? '&' : '?';

            return redirect()->away($payment->return_url . $separator . http_build_query(['payment' => $payment->id, 'result' => $result]));
        }

        return response()->view('payments.return', ['result' => $result]);
    }
}
