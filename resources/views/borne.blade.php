@extends('layouts.app')
@section('title', 'Borne de pointage')
@section('body-class', 'bg-gradient-to-br from-emerald-950 to-green-950 text-white')

@section('content')
<header class="absolute top-4 left-4 z-10">
        <img src="/logo.png" class="rounded-full h-[100px] w-[100px]">
</header>

<main class="min-h-screen flex flex-col items-center justify-center p-6 relative">

    <p class="font-bold text-2xl">Enregistrez votre présence en scannant le code QR</p>

    <div class="absolute top-4 right-4 flex gap-3">

        <button id="btn-secours" type="button"
                class="rounded-lg bg-white/10 hover:bg-white/20 px-4 py-2 text-sm font-medium">
            Pointage de secours (PIN)
        </button>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="rounded-lg bg-white/10 hover:bg-white/20 px-4 py-2 text-sm">Déconnexion</button>
        </form>
    </div>

    <div class="text-center mb-6">
        <p id="clock" class="text-6xl font-bold tabular-nums">--:--</p>
        <p id="date" class="text-lg text-emerald-200 mt-1"></p>
    </div>

    <div class="bg-white rounded-3xl p-5 shadow-2xl w-[min(80vw,420px)]">
        <div id="qr" class="w-full aspect-square flex items-center justify-center text-slate-400">Chargement…</div>
    </div>

    <div class="w-[min(80vw,420px)] mt-5">
        <div class="h-2 rounded-full bg-white/15 overflow-hidden">
            <div id="bar" class="h-full bg-emerald-400 transition-[width] duration-200 ease-linear" style="width:100%"></div>
        </div>
        <p class="text-center text-emerald-200 mt-2 text-sm">
            Nouveau code dans <span id="seconds" class="font-bold text-white tabular-nums">20</span> s
        </p>
    </div>

    <p class="mt-4 text-emerald-100 text-center max-w-md">
        Scannez ce QR code avec votre téléphone (connecté à votre compte) : votre présence est enregistrée immédiatement.
    </p>

    <p id="offline" class="hidden mt-3 text-red-300 text-sm">Connexion au serveur perdue… nouvelle tentative.</p>

    {{-- Confirmation du dernier pointage --}}
    <div id="toast" class="hidden fixed bottom-8 left-1/2 -translate-x-1/2 rounded-2xl bg-emerald-500 text-white px-6 py-4 text-xl font-semibold shadow-2xl text-center"></div>

    {{-- Modal pointage de secours --}}
    <div id="modal" class="hidden fixed inset-0 bg-black/70 items-center justify-center p-4 z-50">
        <form id="pin-form" class="bg-white text-slate-800 rounded-2xl p-6 w-full max-w-sm space-y-4" autocomplete="off">
            <h2 class="text-lg font-bold">Pointage de secours</h2>
            <p class="text-sm text-slate-500">Téléphone déchargé ou indisponible ? Saisissez votre matricule et votre code PIN.</p>
            <div>
                <label class="block text-sm font-medium mb-1" for="matricule">Matricule</label>
                <input id="matricule" type="text" required maxlength="30"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 uppercase">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1" for="pin">Code PIN</label>
                <input id="pin" type="password" inputmode="numeric" pattern="[0-9]{4,8}" required maxlength="8"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 tracking-widest">
            </div>
            <p id="pin-msg" class="hidden text-sm rounded p-2"></p>
            <div class="flex gap-3">
                <button type="button" id="pin-cancel" class="flex-1 rounded-lg border border-slate-300 py-2">Annuler</button>
                <button type="submit" id="pin-submit" class="flex-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2">Valider</button>
            </div>
        </form>
    </div>
</main>

<style>#qr svg { width: 100%; height: auto; display: block; }</style>
@endsection

@push('scripts')
<script>
(function () {
  'use strict';

  const qrBox = document.getElementById('qr');
  const bar = document.getElementById('bar');
  const secondsEl = document.getElementById('seconds');
  const offlineEl = document.getElementById('offline');
  const toast = document.getElementById('toast');
  const modal = document.getElementById('modal');

  let currentToken = '';
  let expiresAt = 0;
  let totalMs = 20000;
  let refreshing = false;
  let lastScanId = null;
  let toastTimer = null;

  /* ---------- Horloge ---------- */
  function updateClock() {
    const now = new Date();
    document.getElementById('clock').textContent =
      now.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
    document.getElementById('date').textContent =
      now.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
  }
  updateClock();
  setInterval(updateClock, 1000);

  /* ---------- QR code ---------- */
  async function refreshQr() {
    if (refreshing) return;
    refreshing = true;
    try {
      const res = await fetch('/borne/token', {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      });
      if (res.status === 401 || res.status === 419) { window.location.href = '/login'; return; }
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const data = await res.json();
      qrBox.innerHTML = data.svg;
      currentToken = data.token;
      totalMs = data.ttl * 1000;
      expiresAt = Date.now() + totalMs;
      offlineEl.classList.add('hidden');
    } catch (e) {
      offlineEl.classList.remove('hidden');
      expiresAt = Date.now() + 3000;
      totalMs = 3000;
    } finally {
      refreshing = false;
    }
  }

  /* ---------- Compte à rebours ---------- */
  function tick() {
    const left = expiresAt - Date.now();
    bar.style.width = Math.max(0, Math.min(100, (left / totalMs) * 100)) + '%';
    secondsEl.textContent = Math.max(0, Math.ceil(left / 1000));
    if (left <= 0) refreshQr();
  }
  setInterval(tick, 200);

  /* ---------- Sondage : token consommé ? dernier pointage ? ---------- */
  function showToast(html) {
    toast.innerHTML = html;
    toast.classList.remove('hidden');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toast.classList.add('hidden'); }, 6000);
  }

  function escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  async function poll() {
    if (!currentToken) return;
    try {
      const res = await fetch('/borne/status?token=' + encodeURIComponent(currentToken), {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { 'Accept': 'application/json' },
      });
      if (!res.ok) return;
      const data = await res.json();

      if (data.last && data.last.id !== lastScanId) {
        lastScanId = data.last.id;
        const label = data.last.type === 'check_in' ? 'Arrivée' : 'Départ';

        const nom = String(data.last.name ?? '').trim();
        const prenoms = String(data.last.prenoms ?? '').trim();
        const nomComplet = [nom, prenoms].filter(Boolean).join(' ');
        const poste = String(data.last.poste ?? '').trim() || 'Poste non renseigné';

        const nameHtml = '<div>✔ ' + escapeHtml(nomComplet) + '</div>';
        const posteHtml = '<div class="text-sm font-normal text-emerald-100 mt-0.5">' + escapeHtml(poste) + '</div>';
        const timeHtml = '<div class="text-sm font-medium mt-1">' + label + ' à ' + escapeHtml(data.last.time) + '</div>';

        showToast(nameHtml + posteHtml + timeHtml);
      }
      if (data.used) refreshQr();
    } catch (e) { /* silencieux : le prochain cycle réessaiera */ }
  }
  setInterval(poll, 2000);

  /* ---------- Modal de secours ---------- */
  const pinForm = document.getElementById('pin-form');
  const pinMsg = document.getElementById('pin-msg');
  const pinSubmit = document.getElementById('pin-submit');

  function openModal() {
    pinForm.reset();
    pinMsg.classList.add('hidden');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.getElementById('matricule').focus();
  }
  function closeModal() {
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    pinForm.reset();
  }
  function setPinMsg(text, ok) {
    pinMsg.textContent = text;
    pinMsg.className = 'text-sm rounded p-2 ' + (ok ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700');
  }

  document.getElementById('btn-secours').addEventListener('click', openModal);
  document.getElementById('pin-cancel').addEventListener('click', closeModal);
  modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });

  pinForm.addEventListener('submit', async function (e) {
    e.preventDefault();
    pinSubmit.disabled = true;
    try {
      const res = await H.api('/borne/secours', {
        matricule: document.getElementById('matricule').value.trim(),
        pin: document.getElementById('pin').value,
      });
      setPinMsg(res.message, true);
      setTimeout(closeModal, 2500);
    } catch (err) {
      setPinMsg(err.message, false);
      document.getElementById('pin').value = '';
    } finally {
      pinSubmit.disabled = false;
    }
  });

  refreshQr();
})();
</script>
@endpush
