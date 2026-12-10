<?php

namespace App\Http\Requests\BookingController;

use App\Support\LocalTime;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /bookings: hold whole slots from GET /courts/{court}/availability.
 */
class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return self::slotRules();
    }

    /**
     * Shared with manual bookings.
     */
    public static function slotRules(): array
    {
        $format = LocalTime::FORMAT;
        $lastDay = LocalTime::now()->addDays((int) config('booking.advance_days'))->toDateString();
        $maxMinutes = (int) config('booking.max_slots') * (int) config('booking.slot_minutes');

        return [
            'court_id' => ['required', 'integer', Rule::exists('courts', 'id')->withoutTrashed()],
            'start_at' => ['required', "date_format:{$format}", "before_or_equal:{$lastDay} 23:59"],
            'end_at' => [
                'required',
                "date_format:{$format}",
                'after:start_at',
                function (string $attribute, mixed $value, \Closure $fail) use ($maxMinutes, $format) {
                    $start = request()->input('start_at');
                    $startAt = is_string($start) ? \DateTimeImmutable::createFromFormat($format, $start) : false;
                    $endAt = is_string($value) ? \DateTimeImmutable::createFromFormat($format, $value) : false;

                    if (!$startAt || !$endAt) {
                        return; // date_format reports it
                    }

                    // Same day, or ending exactly at the following midnight.
                    $sameDay = $startAt->format('Y-m-d') === $endAt->format('Y-m-d')
                        || $endAt->format('Y-m-d H:i') === $startAt->modify('+1 day')->format('Y-m-d') . ' 00:00';

                    if (!$sameDay) {
                        $fail('A booking must start and end on the same day.');
                    } elseif (($endAt->getTimestamp() - $startAt->getTimestamp()) / 60 > $maxMinutes) {
                        $fail("A booking can be at most {$maxMinutes} minutes long.");
                    }
                },
            ],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
