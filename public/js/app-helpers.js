(function (w) {
  'use strict';

  const csrf = () => document.querySelector('meta[name="csrf-token"]').content;

  /* ---------- base64url <-> ArrayBuffer ---------- */
  function b64uToBuf(value) {
    let s = String(value).replace(/-/g, '+').replace(/_/g, '/');
    const pad = s.length % 4;
    if (pad) s += '='.repeat(4 - pad);
    const bin = atob(s);
    const bytes = new Uint8Array(bin.length);
    for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
    return bytes.buffer;
  }

  function bufToB64u(buffer) {
    const bytes = new Uint8Array(buffer);
    let bin = '';
    for (let i = 0; i < bytes.byteLength; i++) bin += String.fromCharCode(bytes[i]);
    return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
  }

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
    try { data = await res.json(); } catch (e) { /* réponse vide (204) */ }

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

  /* ---------- Géolocalisation ---------- */
  function getPosition() {
    return new Promise(function (resolve, reject) {
      if (!navigator.geolocation) {
        return reject(new Error("La géolocalisation n'est pas supportée par ce navigateur."));
      }
      navigator.geolocation.getCurrentPosition(resolve, function (err) {
        const messages = {
          1: "Localisation refusée. Autorisez la localisation pour ce site dans les réglages du navigateur, puis rescannez le QR code.",
          2: 'Position indisponible. Activez le GPS de votre téléphone.',
          3: 'Délai dépassé pour obtenir la position GPS. Placez-vous près d\'une fenêtre et réessayez.',
        };
        reject(new Error(messages[err.code] || 'Impossible de récupérer la position.'));
      }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
    });
  }

  /* ---------- WebAuthn : préparation des options ---------- */
  function prepareCreationOptions(options) {
    const pk = options.publicKey ? options.publicKey : options;
    pk.challenge = b64uToBuf(pk.challenge);
    pk.user.id = b64uToBuf(pk.user.id);
    if (pk.excludeCredentials) {
      pk.excludeCredentials = pk.excludeCredentials.map(function (c) {
        return Object.assign({}, c, { id: b64uToBuf(c.id) });
      });
    }
    return pk;
  }

  function prepareRequestOptions(options) {
    const pk = options.publicKey ? options.publicKey : options;
    pk.challenge = b64uToBuf(pk.challenge);
    if (pk.allowCredentials) {
      pk.allowCredentials = pk.allowCredentials.map(function (c) {
        return Object.assign({}, c, { id: b64uToBuf(c.id) });
      });
    }
    return pk;
  }

  /* ---------- WebAuthn : sérialisation des réponses ---------- */
  function serializeAttestation(cred) {
    return {
      id: cred.id,
      rawId: bufToB64u(cred.rawId),
      type: cred.type,
      response: {
        clientDataJSON: bufToB64u(cred.response.clientDataJSON),
        attestationObject: bufToB64u(cred.response.attestationObject),
      },
    };
  }

  function serializeAssertion(cred) {
    const r = cred.response;
    return {
      id: cred.id,
      rawId: bufToB64u(cred.rawId),
      type: cred.type,
      response: {
        authenticatorData: bufToB64u(r.authenticatorData),
        clientDataJSON: bufToB64u(r.clientDataJSON),
        signature: bufToB64u(r.signature),
        userHandle: r.userHandle ? bufToB64u(r.userHandle) : null,
      },
    };
  }

  function webauthnError(e) {
    if (e && e.name === 'NotAllowedError') return 'Vérification annulée ou expirée. Réessayez.';
    if (e && e.name === 'InvalidStateError') return 'Cet appareil est déjà enrôlé.';
    if (e && e.name === 'SecurityError') return 'Contexte non sécurisé : le site doit être servi en HTTPS avec le bon domaine.';
    return (e && e.message) || 'Erreur biométrique.';
  }

  function ensureWebAuthn() {
    if (!w.PublicKeyCredential || !navigator.credentials) {
      throw new Error("Ce navigateur ne supporte pas l'authentification biométrique (WebAuthn).");
    }
  }

  /* ---------- Enrôlement de l'empreinte ---------- */
  async function registerBiometric(alias) {
    ensureWebAuthn();
    const options = await api('/profil/biometrie/options', {});
    let cred;
    try {
      cred = await navigator.credentials.create({ publicKey: prepareCreationOptions(options) });
    } catch (e) {
      throw new Error(webauthnError(e));
    }
    if (!cred) throw new Error('Aucun credential créé.');
    const payload = serializeAttestation(cred);
    payload.alias = alias || '';
    await api('/profil/biometrie', payload);
  }

  /* ---------- Assertion (vérification de l'empreinte) ---------- */
  async function getAssertion() {
    ensureWebAuthn();
    const options = await api('/pointage/webauthn/options', {});
    let cred;
    try {
      cred = await navigator.credentials.get({ publicKey: prepareRequestOptions(options) });
    } catch (e) {
      throw new Error(webauthnError(e));
    }
    if (!cred) throw new Error('Aucune vérification biométrique reçue.');
    return serializeAssertion(cred);
  }

  w.H = {
    api: api,
    getPosition: getPosition,
    registerBiometric: registerBiometric,
    getAssertion: getAssertion,
    b64uToBuf: b64uToBuf,
    bufToB64u: bufToB64u,
  };
})(window);
