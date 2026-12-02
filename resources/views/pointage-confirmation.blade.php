@extends('layouts.app')
@section('title', 'Confirmation de présence')

@section('content')
<main class="max-w-md mx-auto p-4 min-h-screen flex flex-col justify-center">
    <div class="bg-white rounded-2xl shadow-lg p-6 space-y-5">

        <div class="text-center">
            <h1 class="text-lg font-bold text-slate-700">Pointage</h1>
        </div>

        {{-- Erreur (QR expiré / déjà utilisé / erreur métier) --}}
        @if ($error)
            <div class="rounded-xl bg-red-50 border border-red-200 text-red-800 p-4 text-sm">
                <p class="font-semibold mb-1">Pointage non enregistré</p>
                <p>{{ $error }}</p>
            </div>
        @endif

        {{-- Présent : basé sur l'enregistrement réel du jour en base --}}
        @if ($attendance)
            @php
                $person    = $user ?? ($attendance->user ?? ($attendance->employee ?? null));
                $nom       = trim((string) ($person->name ?? ''));
                $prenoms   = trim((string) ($person->prenoms ?? ''));
                $fullName  = trim($nom . ' ' . $prenoms);
                $poste     = trim((string) ($person->poste ?? ''));
                $matricule = trim((string) ($person->matricule ?? ''));
            @endphp

            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-6 text-center space-y-1.5">
                <div class="mx-auto w-16 h-16 rounded-full bg-emerald-500 text-white flex items-center justify-center text-4xl mb-2">✔</div>
                <p class="text-3xl font-extrabold text-emerald-700">Présent(e)</p>

                @if ($fullName !== '')
                    <p class="text-lg font-bold text-slate-900">{{ $fullName }}</p>
                @endif

                @if ($poste !== '')
                    <p class="text-sm font-semibold text-emerald-800">{{ $poste }}</p>
                @else
                    <p class="text-xs italic text-slate-400">Poste non renseigné</p>
                @endif

                @if ($matricule !== '')
                    <p class="text-xs text-slate-500 font-mono pt-0.5">Matricule : {{ $matricule }}</p>
                @endif
            </div>

            <dl class="grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-lg bg-slate-50 p-3">
                    <dt class="text-slate-500">Heure d'arrivée</dt>
                    <dd class="text-xl font-bold tabular-nums">{{ $attendance->check_in_at?->format('H:i') ?? '—' }}</dd>
                </div>
                <div class="rounded-lg bg-slate-50 p-3">
                    <dt class="text-slate-500">Heure de départ</dt>
                    <dd class="text-xl font-bold tabular-nums">{{ $attendance->check_out_at?->format('H:i') ?? '—' }}</dd>
                </div>
            </dl>

            <div class="text-center">
                @if ($attendance->status === 'late')
                    <span class="rounded-full bg-amber-100 text-amber-700 px-3 py-1 text-sm font-semibold">Présent(En retard)</span>
                @else
                    <span class="rounded-full bg-green-100 text-green-700 px-3 py-1 text-sm font-semibold">Present(À l'heure)</span>
                @endif
            </div>

            <p class="rounded-lg bg-blue-50 text-blue-800 text-sm p-3 text-center">
                @if ($result)
                    {{ $result['message'] }}
                @endif
                Votre présence du {{ $attendance->date->translatedFormat('d F Y') }} est enregistrée avec succes.
            </p>

        @elseif (! $error)
            <div class="rounded-xl bg-blue-50 border border-blue-200 text-blue-800 p-5 text-sm text-center space-y-1">
                <p class="font-semibold">Aucun pointage enregistré aujourd'hui.</p>
                <p>Scannez le QR code affiché à l'accueil avec l'appareil photo de votre téléphone.</p>
            </div>
        @else
            <p class="text-sm text-slate-600 text-center">
                Scannez le QR code actuellement affiché à l'accueil pour pointer.
            </p>
        @endif

        <div class="flex justify-end text-xs text-slate-500 pt-2 border-t">
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="underline">Déconnexion</button></form>
        </div>
    </div>
</main>
@endsection
