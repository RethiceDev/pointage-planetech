<?php

return [
    // Heure limite d'arrivée par défaut (modifiable ensuite dans le dashboard, table attendance_settings)
    'late_time' => env('ATTENDANCE_LATE_TIME', '08:15'),

    // Délai minimal (en minutes) entre l'arrivée et un second scan pour qu'il soit compté comme DÉPART.
    // Avant ce délai, un nouveau scan est un doublon : l'arrivée existante est conservée.
    // 360 = règle des 6 heures. Mets une petite valeur (ex. 2) pour tester le départ en local.
    'checkout_min_minutes' => (int) env('ATTENDANCE_CHECKOUT_MIN_MINUTES', 360),
];
