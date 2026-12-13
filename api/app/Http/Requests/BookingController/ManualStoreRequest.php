<?php

namespace App\Http\Requests\BookingController;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /facilities/{facility}/bookings: staff book for a customer account
 * (customer_email) or a walk-in guest (guest_name, optional guest_phone).
 */
class ManualStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Any front-desk staff (check-in) can book a walk-in guest; booking
        // for a customer's account needs manage-bookings.
        return $this->user()->can($this->filled('customer_email') ? 'manageBookings' : 'checkIn', $this->route('facility'));
    }

    public function rules(): array
    {
        return [
            ...StoreRequest::slotRules(),
            'customer_email' => ['nullable', 'required_without:guest_name', 'email', 'exists:users,email'],
            'guest_name' => ['nullable', 'required_without:customer_email', 'prohibits:customer_email', 'string', 'max:255'],
            'guest_phone' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_email.exists' => 'No account uses this email. Book them as a guest instead.',
        ];
    }
}
