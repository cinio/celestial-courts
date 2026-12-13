<?php

use App\Http\Controllers\Payment\FakeCheckoutController;
use App\Http\Controllers\Payment\PaymentReturnController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Online payments: where the checkout sends the customer back to (then on to the app).
Route::get('payments/{payment}/return', PaymentReturnController::class)
    ->middleware('signed')
    ->name('payments.return');

// The pretend gateway's checkout page (PAYMENT_GATEWAY=fake; local development only).
if (config('payments.gateway') === 'fake') {
    Route::get('checkout/fake/{checkout}', [FakeCheckoutController::class, 'show'])
        ->middleware('signed')
        ->name('payments.fake-checkout');
    Route::get('checkout/fake/{checkout}/{action}', [FakeCheckoutController::class, 'act'])
        ->middleware('signed')
        ->name('payments.fake-checkout.act');
}
