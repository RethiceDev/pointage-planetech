@extends('layouts.app')
@section('title', 'Mon profil & empreinte')

@section('content')
<main class="max-w-md mx-auto p-4 min-h-screen flex flex-col justify-center">
    <div class="bg-white rounded-2xl shadow-lg p-6 space-y-6">
        <div>
            <h1 class="text-xl font-bold">Sécurité du pointage</h1>
            <p class="text-sm text-slate-500">
                Configurez votre empreinte digitale (si compatible) et/ou votre code PIN personnel.
            </p>
        </div>

        @if (session('status'))
            <p class="rounded bg-green-50 text-green-700 text-sm p-2">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <p class="rounded bg-red-50 text-red-700 text-sm p-2">{{ $errors->first() }}</p>
        @endif

        {{-- SECTION EMPREINTE (masquée automatiquement si non supportée) --}}
        <div id="biometric-box" class="space-y-3 border-b pb-5">
            <div>
                <h2 class="text-sm font-semibold">Empreinte digitale</h2>
                <p class="text-xs text-slate-500">
                    Enrôlez ce téléphone une seule fois. Votre empreinte reste sur l'appareil.
                </p>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1" for="alias">Nom de l'appareil</label>
                <input id="alias" type="text" maxlength="60" placeholder="Ex. Mon Samsung"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <button id="btn-enroll" type="button"
                    class="w-full rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 text-sm">
                Enregistrer mon empreinte
            </button>

            <p id="msg" class="hidden text-sm rounded p-2"></p>

            <div>
                <h3 class="text-xs font-semibold uppercase text-slate-500 mb-2">Appareils enrôlés</h3>
                @forelse ($credentials as $credential)
                    <div class="flex items-center justify-between text-sm py-2 border-b last:border-0">
                        <div>
                            <p class="font-medium">{{ $credential->alias ?: 'Appareil' }}</p>
                            <p class="text-xs text-slate-500">Ajouté le {{ $credential->created_at?->format('d/m/Y H:i') }}</p>
                        </div>
                        <form method="POST" action="{{ route('biometric.destroy', $credential->id) }}"
                              onsubmit="return confirm('Supprimer cet appareil ?')">
                            @csrf @method('DELETE')
                            <button class="text-red-600 underline text-xs">Supprimer</button>
                        </form>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">Aucun appareil enrôlé.</p>
                @endforelse
            </div>
        </div>

        {{-- SECTION CODE PIN (toujours disponible comme alternative ou secours) --}}
        <div id="pin-box" class="space-y-3">
            <div>
                <h2 class="text-sm font-semibold">Code PIN personnel</h2>
                <p class="text-xs text-slate-500">
                    @if (filled(auth()->user()->pin_code))
                        Un code PIN est déjà actif sur votre compte. Vous pouvez le modifier ci-dessous.
                    @else
                        Définissez un code PIN (4 à 8 chiffres) utilisé si l'empreinte n'est pas disponible.
                    @endif
                </p>
            </div>

            <form method="POST" action="{{ route('biometric.pin.update') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-sm font-medium mb-1" for="pin">Nouveau code PIN</label>
                    <input id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{4,8}"
                           minlength="4" maxlength="8" required placeholder="Ex. 1234"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1" for="pin_confirmation">Confirmer le code PIN</label>
                    <input id="pin_confirmation" name="pin_confirmation" type="password" inputmode="numeric"
                           pattern="[0-9]{4,8}" minlength="4" maxlength="8" required placeholder="Répétez le PIN"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <button type="submit"
                        class="w-full rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-semibold py-2.5 text-sm">
                    Enregistrer mon code PIN
                </button>
            </form>
        </div>

        <a href="{{ route('pointage') }}" class="block text-center text-sm underline text-slate-600">
            Retour au pointage
        </a>
    </div>
</main>
@endsection

@push('scripts')
<script>
(function () {
  'use strict';

  const bioBox = document.getElementById('biometric-box');
  const btn = document.getElementById('btn-enroll');
  const msg = document.getElementById('msg');
  const pinInput = document.getElementById('pin');

  function show(text, ok) {
    msg.textContent = text;
    msg.className = 'text-sm rounded p-2 ' + (ok ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700');
  }

  function hideBiometricsSilently() {
    bioBox?.classList.add('hidden');
    pinInput?.focus();
  }

  async function checkSupport() {
    if (!window.PublicKeyCredential || typeof H === 'undefined' || typeof H.registerBiometric !== 'function') {
      hideBiometricsSilently();
      return;
    }

    if (typeof PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable === 'function') {
      try {
        const available = await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable();
        if (!available) {
          hideBiometricsSilently();
        }
      } catch (_) {
        hideBiometricsSilently();
      }
    }
  }

  checkSupport();

  btn?.addEventListener('click', async function () {
    btn.disabled = true;
    show('Suivez les instructions de votre téléphone…', true);
    try {
      await H.registerBiometric(document.getElementById('alias').value.trim());
      show('Empreinte enregistrée avec succès.', true);
      setTimeout(function () { window.location.reload(); }, 1200);
    } catch (_) {
      // Pas de message d'erreur rouge : bascule vers le code PIN
      hideBiometricsSilently();
    } finally {
      if (btn) btn.disabled = false;
    }
  });
})();
</script>
@endpush
