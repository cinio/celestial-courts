<?php

return [
    // Every bookable slot is this long; bookings are whole numbers of slots.
    'slot_minutes' => 60,

    // A customer's time to pay online for a booking before it is let go.
    'hold_minutes' => (int) env('BOOKING_HOLD_MINUTES', 15),

    // Unpaid bookings one customer may have at once.
    'max_active_holds' => 3,

    // Longest single booking, in slots.
    'max_slots' => 6,

    // How far ahead customers can book.
    'advance_days' => 60,

    // Weekly bookings: most weeks in one series (kept within advance_days),
    // and how many series one customer may have running at once.
    'series_max_weeks' => 8,
    'max_active_series' => 3,
    // Staff can check a customer in from this many minutes before the start.
    'check_in_opens_minutes' => 30,
];
