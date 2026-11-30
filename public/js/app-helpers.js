(function (w) {
  'use strict';

  const csrf = () => document.querySelector('meta[name="csrf-token"]').content;

  /* ---------- fetch JSON avec CSRF ---------- */
  async function api(url, body, method) {
    const res = await fetch(url, {
      method: method || 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrf(),
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: body === undefined ? undefined : JSON.stringify(body),
    });

    let data = null;
    try { data = await res.json(); } catch (e) { /* réponse vide */ }

    if (!res.ok) {
      let message = (data && data.message) || ('Erreur ' + res.status);
      if (res.status === 401 || res.status === 419) message = 'Session expirée. Reconnectez-vous.';
      const err = new Error(message);
      err.status = res.status;
      err.data = data;
      throw err;
    }
    return data;
  }

  w.H = { api: api };
})(window);
