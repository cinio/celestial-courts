<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Wall-clock time at the facilities (config app.local_timezone).
 */
class LocalTime
{
    /** Format used for date-times in the API: facility local time, no offset. */
    public const FORMAT = 'Y-m-d H:i';

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(config('app.local_timezone'));
    }

    /** "Now" as a naive wall-clock string, comparable with stored values. */
    public static function nowString(): string
    {
        return self::now()->format(self::FORMAT);
    }
}
