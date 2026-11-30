<?php

namespace App\Http\Controllers;

use App\Exceptions\AttendanceException;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class KioskController extends Controller
{
    public const TOKEN_DISPLAY_SECONDS = 20; // durée d'affichage côté borne
    public const TOKEN_CACHE_SECONDS   = 25; // durée de vie réelle en cache (marge réseau)

    public static function cacheKey(string $token): string
    {
        return 'qr_token:'.$token;
    }

    public function index()
    {
        return view('borne');
    }

    /** Génère un token à usage unique et le QR code SVG correspondant. */
    public function token(): JsonResponse
    {
        $token = Str::random(40);

        Cache::put(self::cacheKey($token), true, now()->addSeconds(self::TOKEN_CACHE_SECONDS));

        $url = route('pointage', ['token' => $token]);

        $svg = (string) QrCode::format('svg')
            ->size(360)
            ->margin(1)
            ->errorCorrection('M')
            ->generate($url);

        // Retire la déclaration XML pour pouvoir injecter le SVG directement dans le DOM
        $svg = preg_replace('/^<\?xml.*?\?>\s*/s', '', $svg);

        return response()->json([
            'token' => $token,
            'svg'   => $svg,
            'ttl'   => self::TOKEN_DISPLAY_SECONDS,
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * La borne interroge ce endpoint toutes les 2 s :
     * - "used" = true quand le token a été consommé (ou a expiré) -> la borne génère un nouveau QR
     * - "last" = dernier pointage réussi (pour l'affichage de confirmation)
     */
    public function status(Request $request): JsonResponse
    {
        $token = (string) $request->query('token', '');

        return response()->json([
            'used' => $token !== '' && ! Cache::has(self::cacheKey($token)),
            'last' => Cache::get('kiosk:last_scan'),
        ])->header('Cache-Control', 'no-store');
    }

    /** Mode secours : matricule + PIN personnel, pointage sans téléphone. */
    public function secours(Request $request, AttendanceService $service): JsonResponse
    {
        $data = $request->validate([
            'matricule' => 'required|string|max:30',
            'pin'       => 'required|digits_between:4,8',
        ]);

        $key = 'pin-secours:'.Str::lower($data['matricule']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return response()->json(['message' => "Trop de tentatives. Réessayez dans {$seconds} s."], 429);
        }

        $user = User::where('matricule', $data['matricule'])
            ->whereIn('role', ['employee', 'admin'])
            ->first();

        if (! $user || ! $user->pin_code || ! Hash::check($data['pin'], $user->pin_code)) {
            RateLimiter::hit($key, 300);
            return response()->json(['message' => 'Matricule ou PIN incorrect.'], 422);
        }

        RateLimiter::clear($key);

        try {
            $result = $service->record($user, 'pin_borne');
        } catch (AttendanceException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        if ($result['type'] !== 'duplicate') {
            Cache::put('kiosk:last_scan', [
                'id'   => (string) Str::uuid(),
                'name' => $user->name,
                'type' => $result['type'],
                'time' => $result['time'],
            ], 20);
        }

        return response()->json(['ok' => true, 'message' => $user->name.' : '.$result['message']]);
    }
}
