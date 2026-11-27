@extends('layouts.app')
@section('title', 'Pointage')

@section('content')
<main class="max-w-md mx-auto p-4 min-h-screen flex flex-col justify-center">
    <div class="bg-white rounded-2xl shadow-lg p-6 space-y-6">
        <div class="text-center">
            <h1 class="text-xl font-bold">Pointage</h1>
            <p class="text-sm text-slate-500">{{ auth()->user()->name }}</p>
        </div>

        @if (! $hasCredential && ! $hasPin)
            <div class="rounded-lg bg-amber-50 text-amber-800 p-4 text-sm space-y-3">
                <p>Enregistrez votre empreinte digitale ou votre code PIN dans votre profil avant de pointer.</p>
                <a href="{{ route('biometric.profile') }}"
                   class="inline-block rounded-lg bg-amber-600 text-white font-semibold px-4 py-2">Configurer mon profil</a>
            </div>
        @elseif (! $token)
            <div class="rounded-lg bg-blue-50 text-blue-800 p-4 text-sm">
                Scannez le QR code affiché sur l'écran de l'accueil avec l'appareil photo de votre téléphone pour pointer.
            </div>
        @else
            <ol id="steps" class="space-y-4">
                <li data-step="token" class="flex items-start gap-3 text-slate-400">
                    <span class="icon text-xl w-6 text-center">○</span>
                    <div><p class="font-medium">1. Vérification du QR code</p><p class="detail text-sm"></p></div>
                </li>
                <li data-step="gps" class="flex items-start gap-3 text-slate-400">
                    <span class="icon text-xl w-6 text-center">○</span>
                    <div><p class="font-medium">2. Localisation GPS</p><p class="detail text-sm"></p></div>
                </li>
                <li data-step="bio" class="flex items-start gap-3 text-slate-400">
                    <span class="icon text-xl w-6 text-center">○</span>
                    <div class="w-full">
                        <p class="font-medium">3. Validation d'identité</p>
                        <p class="detail text-sm"></p>

                        @if ($hasPin)
                            <form id="pin-fallback-form" class="hidden mt-3 space-y-2">
                                <input type="password" inputmode="numeric" pattern="[0-9]*" id="pin-input"
                                       placeholder="Entrez votre code PIN" required
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800">
                                <button type="submit"
                                        class="w-full rounded-lg bg-blue-600 text-white text-sm font-semibold py-2">
                                    Valider avec mon code PIN
                                </button>
                            </form>
                            <button type="button" id="switch-to-pin"
                                    class="hidden mt-2 text-xs text-slate-500 underline">
                                Utiliser mon code PIN plutôt que l'empreinte
                            </button>
                        @endif
                    </div>
                </li>
                <li data-step="done" class="flex items-start gap-3 text-slate-400">
                    <span class="icon text-xl w-6 text-center">○</span>
                    <div><p class="font-medium">4. Confirmation</p><p class="detail text-sm"></p></div>
                </li>
            </ol>

            <div id="result" class="hidden rounded-lg p-4 text-sm font-medium"></div>
        @endif

        <div class="flex justify-between text-xs text-slate-500 pt-2 border-t">
            <a href="{{ route('biometric.profile') }}" class="underline">Mon profil / empreinte</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="underline">Déconnexion</button></form>
        </div>
    </div>
</main>
@endsection

@if (($hasCredential || $hasPin) && $token)
@push('scripts')
<script>
(function () {
  'use strict';

  const TOKEN = @json($token);
  const HAS_CREDENTIAL = @json($hasCredential);
  const HAS_PIN = @json($hasPin);
  const ICONS = { pending: '○', run: '⏳', ok: '✔', error: '✖' };
  const COLORS = {
    pending: 'text-slate-400', run: 'text-blue-600', ok: 'text-green-600', error: 'text-red-600',
  };
  const resultBox = document.getElementById('result');
  const pinForm = document.getElementById('pin-fallback-form');
  const pinInput = document.getElementById('pin-input');
  const switchPinBtn = document.getElementById('switch-to-pin');

  function setStep(name, state, detail) {
    const li = document.querySelector('[data-step="' + name + '"]');
    li.querySelector('.icon').textContent = ICONS[state];
    li.className = 'flex items-start gap-3 ' + COLORS[state];
    if (detail !== undefined) li.querySelector('.detail').textContent = detail;
  }

  function showResult(text, ok) {
    resultBox.textContent = text;
    resultBox.className = 'rounded-lg p-4 text-sm font-medium ' +
      (ok ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800');
  }

  async function isWebAuthnReady() {
    if (!HAS_CREDENTIAL || !window.PublicKeyCredential) return false;
    if (typeof PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable !== 'function') {
      return false;
    }
    try {
      return await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable();
    } catch (_) {
      return false;
    }
  }

  function showPinFallbackSilently() {
    if (!HAS_PIN || !pinForm) return false;
    setStep('bio', 'run', 'Entrez votre code PIN pour valider votre présence');
    pinForm.classList.remove('hidden');
    switchPinBtn?.classList.add('hidden');
    pinInput?.focus();
    return true;
  }

  async function completeWithData(res) {
    setStep('bio', 'ok', 'Identité confirmée');
    setStep('done', 'ok', res.message);
    showResult(res.message + ' Vous pouvez fermer cette page.', true);
  }

  if (pinForm) {
    switchPinBtn?.addEventListener('click', function () {
      showPinFallbackSilently();
    });

    pinForm.addEventListener('submit', async function (ev) {
      ev.preventDefault();
      try {
        pinForm.querySelector('button').disabled = true;
        setStep('done', 'run', 'Enregistrement…');
        const res = await H.api('/pointage/confirm-pin', { pin: pinInput.value });
        await completeWithData(res);
      } catch (e) {
        pinForm.querySelector('button').disabled = false;
        setStep('bio', 'run', 'Entrez votre code PIN pour valider votre présence');
        showResult(e.message, false);
      }
    });
  }

  async function run() {
    let current = 'token';
    try {
      // ÉTAPE A : token QR
      setStep('token', 'run', 'Vérification en cours…');
      await H.api('/pointage/token', { token: TOKEN });
      setStep('token', 'ok', 'QR code valide');

      // ÉTAPE B : GPS
      current = 'gps';
      setStep('gps', 'run', 'Autorisez la localisation si demandé…');
      const pos = await H.getPosition();
      const gps = await H.api('/pointage/gps', {
        latitude: pos.coords.latitude,
        longitude: pos.coords.longitude,
        accuracy: pos.coords.accuracy,
      });
      setStep('gps', 'ok', 'Vous êtes à ' + Math.round(gps.distance) + ' m du bureau');

      // ÉTAPE C : empreinte WebAuthn ou bascule silencieuse sur PIN
      current = 'bio';
      const bioAvailable = await isWebAuthnReady();

      if (!bioAvailable && showPinFallbackSilently()) {
        return;
      }

      if (HAS_PIN && switchPinBtn) {
        switchPinBtn.classList.remove('hidden');
      }

      setStep('bio', 'run', 'Posez votre doigt sur le capteur…');
      try {
        const assertion = await H.getAssertion();
        current = 'done';
        setStep('done', 'run', 'Enregistrement…');
        const res = await H.api('/pointage/confirm', assertion);
        await completeWithData(res);
      } catch (bioErr) {
        // Si le navigateur/appareil ne supporte pas ou échoue : passage direct au PIN sans erreur
        if (showPinFallbackSilently()) {
          return;
        }
        throw bioErr;
      }
    } catch (e) {
      setStep(current, 'error', e.message);
      showResult(e.message + ' — Rescannez le QR code à l\'accueil pour réessayer.', false);
    }
  }

  run();
})();
</script>
@endpush
@endif
