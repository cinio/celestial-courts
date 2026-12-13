<?php

namespace App\Http\Requests\BookingSeriesController;

use App\Http\Requests\BookingController\StoreRequest as BookingStoreRequest;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The first week (court, start_at, end_at as for a single booking) and how
 * many weeks in total.
 */
class PreviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            ...BookingStoreRequest::slotRules(),
            'weeks' => ['required', 'integer', 'min:2', 'max:' . (int) config('booking.series_max_weeks')],
        ];
    }
}
