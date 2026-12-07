<?php

return [
    // Maximum Hamming distance for duplicate attendance photos; the service clamps it to 0 through 64.
    'photo_dhash_threshold' => (int) env('ATTENDANCE_PHOTO_DHASH_THRESHOLD', 6),
];
