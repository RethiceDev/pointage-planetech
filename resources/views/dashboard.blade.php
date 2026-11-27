@extends('layouts.app')
@section('title', 'Tableau de bord')

@section('content')
@php
    $methods = ['qr_biometrie' => 'QR + GPS + empreinte', 'pin_borne' => 'PIN (borne)'];
@endphp
<div class="max-w-7xl mx-auto p-4 sm:p-6 space-y-6">

    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold">Présences</h1>
            <p class="text-sm text-slate-500">{{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('l d F Y') }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('borne.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm">Ouvrir la borne</a>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm">Déconnexion</button>
            </form>
        </div>
    </header>

    @if (session('status'))
        <p class="rounded-lg bg-green-50 text-green-700 text-sm p-3">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div class="rounded-lg bg-red-50 text-red-700 text-sm p-3">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Statistiques --}}
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl p-4 shadow-sm"><p class="text-sm text-slate-500">Employés</p><p class="text-3xl font-bold">{{ $stats['total'] }}</p></div>
        <div class="bg-white rounded-xl p-4 shadow-sm"><p class="text-sm text-slate-500">Présents</p><p class="text-3xl font-bold text-green-600">{{ $stats['present'] }}</p></div>
        <div class="bg-white rounded-xl p-4 shadow-sm"><p class="text-sm text-slate-500">En retard</p><p class="text-3xl font-bold text-amber-600">{{ $stats['late'] }}</p></div>
        <div class="bg-white rounded-xl p-4 shadow-sm"><p class="text-sm text-slate-500">Absents</p><p class="text-3xl font-bold text-red-600">{{ $stats['absent'] }}</p></div>
    </section>

    {{-- Filtres --}}
    <form method="GET" action="{{ route('dashboard') }}" class="bg-white rounded-xl p-4 shadow-sm flex flex-wrap items-end gap-4">
        <div>
            <label class="block text-xs font-medium mb-1" for="f-date">Date</label>
            <input id="f-date" type="date" name="date" value="{{ $date }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium mb-1" for="f-emp">Employé</label>
            <select id="f-emp" name="employee_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm min-w-[12rem]">
                <option value="">Tous</option>
                @foreach ($employees as $employee)
                    <option value="{{ $employee->id }}" @selected((string) $employeeId === (string) $employee->id)>{{ $employee->name }}</option>
                @endforeach
            </select>
        </div>
        <button class="rounded-lg bg-blue-600 text-white text-sm font-semibold px-4 py-2">Filtrer</button>
        <a href="{{ route('dashboard') }}" class="text-sm underline text-slate-500 py-2">Réinitialiser</a>
    </form>

    {{-- Tableau --}}
    <section class="bg-white rounded-xl shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500">
                <tr>
                    <th class="px-4 py-3">Employé</th>
                    <th class="px-4 py-3">Matricule</th>
                    <th class="px-4 py-3">Statut</th>
                    <th class="px-4 py-3">Arrivée</th>
                    <th class="px-4 py-3">Départ</th>
                    <th class="px-4 py-3">Distance GPS</th>
                    <th class="px-4 py-3">Méthode</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($rows as $row)
                    @php $a = $row['attendance']; @endphp
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $row['user']->name }}</td>
                        <td class="px-4 py-3">{{ $row['user']->matricule ?? '—' }}</td>
                        <td class="px-4 py-3">
                            @if (! $a)
                                <span class="rounded-full bg-red-100 text-red-700 px-2.5 py-1 text-xs font-semibold">Absent</span>
                            @elseif ($a->status === 'late')
                                <span class="rounded-full bg-green-100 text-green-700 px-2.5 py-1 text-xs font-semibold">Present (En retard)</span>
                            @else
                                <span class="rounded-full bg-green-100 text-green-700 px-2.5 py-1 text-xs font-semibold">Present (À l'heure)</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 tabular-nums">{{ $a?->check_in_at?->format('H:i') ?? '—' }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $a?->check_out_at?->format('H:i') ?? '—' }}</td>
                        <td class="px-4 py-3">
                            @if ($a && $a->check_in_distance !== null)
                                {{ round($a->check_in_distance) }} m
                                @if ($a->check_out_distance !== null) <span class="text-slate-400">/ {{ round($a->check_out_distance) }} m</span> @endif
                            @else — @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($a)
                                {{ $methods[$a->check_in_method] ?? $a->check_in_method }}
                                @if ($a->check_out_method && $a->check_out_method !== $a->check_in_method)
                                    <span class="text-slate-400">/ {{ $methods[$a->check_out_method] ?? $a->check_out_method }}</span>
                                @endif
                            @else — @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">Aucun employé.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    {{-- Paramètres --}}
    <section class="bg-white rounded-xl p-5 shadow-sm">
        <h2 class="text-lg font-bold mb-4">Paramètres de pointage</h2>
        <form method="POST" action="{{ route('dashboard.settings') }}" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @csrf @method('PUT')
            <div>
                <label class="block text-xs font-medium mb-1" for="s-lat">Latitude du bureau</label>
                <input id="s-lat" name="office_latitude" type="number" step="any" required
                       value="{{ old('office_latitude', $setting->office_latitude) }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1" for="s-lng">Longitude du bureau</label>
                <input id="s-lng" name="office_longitude" type="number" step="any" required
                       value="{{ old('office_longitude', $setting->office_longitude) }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1" for="s-radius">Rayon autorisé (m)</label>
                <input id="s-radius" name="radius_m" type="number" min="10" max="5000" required
                       value="{{ old('radius_m', $setting->radius_m) }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1" for="s-acc">Précision GPS max (m)</label>
                <input id="s-acc" name="max_accuracy_m" type="number" min="10" max="500" required
                       value="{{ old('max_accuracy_m', $setting->max_accuracy_m) }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1" for="s-late">Heure limite d'arrivée</label>
                <input id="s-late" name="late_time" type="time" required
                       value="{{ old('late_time', substr($setting->late_time, 0, 5)) }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="flex items-end gap-3">
                <button type="button" id="btn-here" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Utiliser ma position</button>
                <button class="rounded-lg bg-blue-600 text-white text-sm font-semibold px-4 py-2">Enregistrer</button>
            </div>
        </form>
        <p id="here-msg" class="text-xs text-slate-500 mt-2"></p>
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
  'use strict';

  // Bouton "Utiliser ma position" : pré-remplit latitude/longitude avec le GPS de l'appareil
  document.getElementById('btn-here').addEventListener('click', async function () {
    const msg = document.getElementById('here-msg');
    msg.textContent = 'Localisation en cours…';
    try {
      const pos = await H.getPosition();
      document.getElementById('s-lat').value = pos.coords.latitude.toFixed(7);
      document.getElementById('s-lng').value = pos.coords.longitude.toFixed(7);
      msg.textContent = 'Position récupérée (précision ≈ ' + Math.round(pos.coords.accuracy) + ' m). Pensez à enregistrer.';
    } catch (e) {
      msg.textContent = e.message;
    }
  });

  // Temps réel : rafraîchissement automatique toutes les 30 s pour la journée en cours
  @if ($isToday)
  setInterval(function () {
    const active = document.activeElement;
    const typing = active && ['INPUT', 'SELECT', 'TEXTAREA'].includes(active.tagName);
    if (!typing) window.location.reload();
  }, 30000);
  @endif
})();
</script>
@endpush
