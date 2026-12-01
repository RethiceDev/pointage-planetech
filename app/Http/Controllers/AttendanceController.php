<?php

namespace App\Http\Controllers;

use App\Exceptions\AttendanceException;
use App\Models\Attendance;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AttendanceController extends Controller
{
    /**
     * GET /pointage?token=XXXX
     * Vérifie et consomme le jeton (usage unique), enregistre la présence de l'utilisateur
     * authentifié, puis redirige vers la page de confirmation.
     */
    public function scan(Request $request, AttendanceService $service): RedirectResponse
    {
        $token = $request->query('token');

        // Pas de jeton : simple consultation du statut du jour
        if (! is_string($token) || $token === '') {
            return redirect()->route('pointage.confirmation');
        }

        // Cache::pull = lecture + suppression : le jeton ne peut servir qu'une seule fois
        if (strlen($token) !== 40 || ! Cache::pull(KioskController::cacheKey($token))) {
            return redirect()->route('pointage.confirmation')->with(
                'pointage_error',
                "QR code expiré ou déjà utilisé. Scannez le QR code actuellement affiché à l'accueil."
            );
        }

        $user = $request->user();

        try {
            $result = $service->record($user, 'qr');
        } catch (AttendanceException $e) {
            return redirect()->route('pointage.confirmation')->with('pointage_error', $e->getMessage());
        }

        // Les doublons ne changent rien : on n'affiche pas de "nouveau pointage" sur la borne
        if ($result['type'] !== 'duplicate') {
            Cache::put('kiosk:last_scan', [
                'id'      => (string) Str::uuid(),
                'name'    => $user->name,
                'prenoms' => $user->prenoms,
                'poste'   => $user->poste,
                'type'    => $result['type'],
                'time'    => $result['time'],
            ], 20);
        }

        return redirect()->route('pointage.confirmation')->with('pointage_result', $result);
    }

    /**
     * GET /pointage/confirmation
     * Le statut "Présent" s'appuie sur l'enregistrement réel du jour en base :
     * il reste donc visible au rechargement de la page.
     */
    public function confirmation(Request $request)
    {
        $user = $request->user();

        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', today())
            ->first();

        return view('pointage-confirmation', [
            'user'       => $user,
            'attendance' => $attendance,
            'result'     => session('pointage_result'),
            'error'      => session('pointage_error'),
        ]);
    }
}
