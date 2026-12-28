<?php

return [
    // Write APIs memerlukan Bearer token Sanctum secara default.
    'protect_writes' => env('SENSOR_PROTECT_WRITES', true),
    'public_reads' => env('SENSOR_PUBLIC_READS', true),
    // Batas row per permintaan history; export memakai batas terpisah.
    'max_export_rows' => (int) env('SENSOR_MAX_EXPORT_ROWS', 100000),
];
