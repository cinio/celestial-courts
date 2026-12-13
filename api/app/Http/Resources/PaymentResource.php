<?php

namespace App\Http\Resources;

use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Payment
 */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            // pending | paid | partially_refunded | refunded | expired | failed
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'amount' => $this->amount,
            'refunded_amount' => $this->refunded_amount,
            'currency' => $this->currency,
            // gcash, paymaya, qrph, card; cash when paid at the desk.
            'method' => $this->payment_method,
            'at_the_desk' => $this->provider === PaymentService::AT_THE_DESK,
            'booking_id' => $this->booking_id,
            'series_id' => $this->series_id,
            // Open this to pay. Only while pending, and only for the customer.
            'checkout_url' => $this->when(
                $this->status->value === 'pending' && (int) $request->user()?->id === (int) $this->user_id,
                $this->checkout_url,
            ),
            'refunds' => $this->whenLoaded('transactions', fn () => $this->transactions
                ->where('type', 'refund')
                ->values()
                ->map(fn ($refund) => [
                    'amount' => $refund->amount,
                    // processing | succeeded | failed
                    'status' => $refund->status,
                    'created_at' => $refund->created_at?->toISOString(),
                ])),
            'paid_at' => $this->paid_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
