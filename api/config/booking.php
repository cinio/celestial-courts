<?php

return [
    // Every bookable slot is this long; bookings are whole numbers of slots.
    'slot_minutes' => 60,

    // How long a customer's hold lasts before they must confirm.
    'hold_minutes' => (int) env('BOOKING_HOLD_MINUTES', 10),

    // Unconfirmed holds one customer may have at once.
    'max_active_holds' => 3,

    // Longest single booking, in slots.
    'max_slots' => 6,

    // How far ahead customers can book.
    'advance_days' => 60,

    // Staff can check a customer in from this many minutes before the start.
    'check_in_opens_minutes' => 30,
];
