<?php

namespace App\Http\Controllers;

use App\Exceptions\AttendanceException;
use App\Models\AttendanceSetting;
use App\Services\AttendanceService;
use App\Support\Geo;
use App\Support\PointageState;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laragear\WebAuthn\Http\Requests\AssertedRequest;

class AttendanceController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        return view('pointage', [
            'token'         => $request->query('token'),
            'hasCredential' => $user->webAuthnCredentials()->exists(),
            'hasPin'        => filled($user->pin_code),
        ]);
    }

    /** ÉTAPE A : vérifie et consomme le token QR (usage unique). */
    public function verifyToken(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => 'required|string|size:40']);

        $user = $request->user();
        if (! $user->webAuthnCredentials()->exists() && ! filled($user->pin_code)) {
            return response()->json([
                'message' => "Configurez votre empreinte ou votre code PIN dans votre profil avant de pointer.",
            ], 409);
        }

        if (! Cache::pull(KioskController::cacheKey($data['token']))) {
            PointageState::clear($request);
            return response()->json([
                'message' => 'QR code expiré ou déjà utilisé. Scannez le QR code actuellement affiché à l\'accueil.',
            ], 422);
        }

        PointageState::start($request);

        return response()->json(['ok' => true]);
    }

    /** ÉTAPE B : contrôle GPS (précision + distance Haversine). */
    public function verifyGps(Request $request): JsonResponse
    {
        if (! PointageState::get($request)) {
            return response()->json(['message' => 'Session de pointage expirée. Rescannez le QR code.'], 422);
        }

        $data = $request->validate([
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy'  => 'required|numeric|min:0',
        ]);

        $setting = AttendanceSetting::current();

        if ($data['accuracy'] > $setting->max_accuracy_m) {
            PointageState::clear($request);
            return response()->json([
                'message' => 'Signal GPS trop imprécis ('.round($data['accuracy']).' m, maximum '
                    .$setting->max_accuracy_m.' m). Activez la localisation précise puis rescannez le QR code.',
            ], 422);
        }

        $distance = Geo::haversine(
            (float) $data['latitude'], (float) $data['longitude'],
            $setting->office_latitude, $setting->office_longitude
        );

        if ($distance > $setting->radius_m) {
            PointageState::clear($request);
            return response()->json([
                'message' => 'Vous êtes à '.round($distance).' m du bureau (rayon autorisé : '.$setting->radius_m.' m).',
            ], 422);
        }

        PointageState::markGps($request, $distance);

        return response()->json(['ok' => true, 'distance' => round($distance, 1)]);
    }

    /** ÉTAPE C (Biométrie) : vérifie la signature WebAuthn puis enregistre la présence. */
    public function confirm(AssertedRequest $request, AttendanceService $service): JsonResponse
    {
        $state = PointageState::get($request, needGps: true);

        if (! $state) {
            return response()->json(['message' => 'Session de pointage expirée. Rescannez le QR code.'], 422);
        }

        $expectedId = (int) $request->user()->id;
        $ok = $request->login();

        if (! $ok || (int) Auth::id() !== $expectedId) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json(['message' => 'Vérification biométrique refusée.'], 403);
        }

        return $this->finalizeAttendance($request, $service, $state['distance'], 'qr_biometrie');
    }

    /** ÉTAPE C (Repli PIN) : utilisé quand le navigateur ne supporte pas l'empreinte ou échoue. */
    public function confirmPin(Request $request, AttendanceService $service): JsonResponse
    {
        $state = PointageState::get($request, needGps: true);

        if (! $state) {
            return response()->json(['message' => 'Session de pointage expirée. Rescannez le QR code.'], 422);
        }

        $data = $request->validate([
            'pin' => 'required|digits_between:4,8',
        ]);

        $user = $request->user();
        $rateKey = 'pointage-pin:'.$user->id.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);
            return response()->json(['message' => "Trop de tentatives. Réessayez dans {$seconds} s."], 429);
        }

        if (! $user->pin_code || ! Hash::check($data['pin'], $user->pin_code)) {
            RateLimiter::hit($rateKey, 300);
            return response()->json(['message' => 'Code PIN incorrect.'], 422);
        }

        RateLimiter::clear($rateKey);

        return $this->finalizeAttendance($request, $service, $state['distance'], 'pin_fallback');
    }

    private function finalizeAttendance(Request $request, AttendanceService $service, float $distance, string $method): JsonResponse
    {
        $user = $request->user();

        try {
            $result = $service->record($user, $method, $distance);
        } catch (AttendanceException $e) {
            PointageState::clear($request);
            return response()->json(['message' => $e->getMessage()], 422);
        }

        PointageState::clear($request);

        Cache::put('kiosk:last_scan', [
            'id'   => (string) Str::uuid(),
            'name' => $user->name,
            'type' => $result['type'],
            'time' => $result['time'],
        ], 20);

        return response()->json(['ok' => true] + $result);
    }
}
