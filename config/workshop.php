<?php

return [
    'open_time' => env('WORKSHOP_OPEN_TIME', '08:00'),
    'close_time' => env('WORKSHOP_CLOSE_TIME', '17:00'),
    'daily_booking_limit' => env('WORKSHOP_DAILY_BOOKING_LIMIT', 100),
    'booking_duration_minutes' => env('WORKSHOP_BOOKING_DURATION_MINUTES', 120),
];
