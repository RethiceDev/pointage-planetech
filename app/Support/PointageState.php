<?php

namespace App\Support;

use Illuminate\Http\Request;

class PointageState
{
    private const KEY = 'pointage';

    public static function start(Request $request): void
    {
        $request->session()->put(self::KEY, [
            'token_ok_at' => now()->timestamp,
            'gps_ok'      => false,
            'distance'    => null,
        ]);
    }

    public static function markGps(Request $request, float $distance): void
    {
        $state = $request->session()->get(self::KEY, []);
        $state['gps_ok'] = true;
        $state['distance'] = round($distance, 2);
        $request->session()->put(self::KEY, $state);
    }

    /** Retourne l'état s'il est valide et assez récent, sinon null. */
    public static function get(Request $request, bool $needGps = false): ?array
    {
        $state = $request->session()->get(self::KEY);

        if (! $state || (now()->timestamp - ($state['token_ok_at'] ?? 0)) > config('attendance.step_ttl')) {
            self::clear($request);
            return null;
        }

        if ($needGps && empty($state['gps_ok'])) {
            return null;
        }

        return $state;
    }

    public static function clear(Request $request): void
    {
        $request->session()->forget(self::KEY);
    }
}
