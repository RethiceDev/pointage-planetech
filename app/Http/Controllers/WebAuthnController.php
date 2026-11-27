<?php

namespace App\Http\Controllers;

use App\Support\PointageState;
use Illuminate\Http\Request;
use Laragear\WebAuthn\Http\Requests\AssertionRequest;
use Laragear\WebAuthn\Http\Requests\AttestationRequest;
use Laragear\WebAuthn\Http\Requests\AttestedRequest;

class WebAuthnController extends Controller
{

    public function updatePin(Request $request)
    {
        $data = $request->validate([
            'pin' => ['required', 'digits_between:4,8', 'confirmed'],
        ]);

        $request->user()->update([
            'pin_code' => \Illuminate\Support\Facades\Hash::make($data['pin']),
        ]);

        return back()->with('status', 'Code PIN enregistré avec succès.');
    }

    /** Page de profil : enrôlement de l'empreinte + liste des appareils. */
    public function profile(Request $request)
    {
        return view('profile-biometric', [
            'credentials' => $request->user()->webAuthnCredentials()->get(),
        ]);
    }

    /** Enrôlement 1/2 : options de création (challenge) -> navigator.credentials.create(). */
    public function registerOptions(AttestationRequest $request)
    {
        // Vérification utilisateur exigée : empreinte / visage / code du téléphone
        return $request->secureRegistration()->toCreate();
    }

    /** Enrôlement 2/2 : valide l'attestation et enregistre la clé publique. */
    public function register(AttestedRequest $request)
    {
        $request->validate(['alias' => 'nullable|string|max:60']);

        $request->save(['alias' => $request->input('alias') ?: 'Mon téléphone']);

        return response()->noContent();
    }

    public function destroy(Request $request, string $id)
    {
        $request->user()->webAuthnCredentials()->whereKey($id)->delete();

        return back()->with('status', 'Appareil supprimé.');
    }

    /** Assertion 1/2 : options de vérification (challenge) -> navigator.credentials.get(). Exige token + GPS validés. */
    public function assertionOptions(AssertionRequest $request)
    {
        if (! PointageState::get($request, needGps: true)) {
            return response()->json(['message' => 'Étapes précédentes non validées. Rescannez le QR code.'], 422);
        }

        return $request->secureLogin()->toVerify($request->user());
    }
}
