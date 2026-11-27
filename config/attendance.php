<?php

return [
    'office_latitude'           => (float) env('OFFICE_LATITUDE', 6.3703),
    'office_longitude'          => (float) env('OFFICE_LONGITUDE', 2.3912),
    'radius_m'                  => (int) env('OFFICE_RADIUS_M', 50),
    'max_accuracy_m'            => (int) env('OFFICE_MAX_ACCURACY_M', 100),
    'late_time'                 => env('ATTENDANCE_LATE_TIME', '08:15'),
    'min_minutes_between_scans' => 5,    // délai minimal entre l'arrivée et le départ
    'step_ttl'                  => 180,  // secondes pour finir GPS + empreinte après le scan du QR
];
