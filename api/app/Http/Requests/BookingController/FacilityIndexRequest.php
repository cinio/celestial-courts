<?php

namespace App\Http\Requests\BookingController;

use App\Enums\BookingStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FacilityIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewBookings', $this->route('facility'));
    }

    public function rules(): array
    {
        return [
            'date' => ['nullable', 'date_format:Y-m-d'],
            // A customer's bookings here: an account, or a walk-in guest by name.
            'customer_id' => ['nullable', 'integer'],
            'guest_name' => ['nullable', 'string', 'max:255'],
            // Name, email, phone or booking number.
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(BookingStatus::class)],
            'court_id' => ['nullable', 'integer'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
