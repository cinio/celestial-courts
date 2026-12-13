<?php

namespace App\Http\Requests\BookingSeriesController;

/**
 * Book the series. skip_unavailable: leave out weeks that are taken
 * (otherwise any taken week is a 422 listing them).
 */
class StoreRequest extends PreviewRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'skip_unavailable' => ['nullable', 'boolean'],
        ];
    }
}
