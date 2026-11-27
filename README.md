# Application de pointage Laravel : QR dynamique + GPS + empreinte WebAuthn

Laravel 11/12 · Blade · JavaScript natif · MySQL

## Contenu du dossier

Ce dossier contient uniquement les fichiers à ajouter à un projet Laravel neuf (même arborescence).

- `app/` : modèles, contrôleurs, middleware, service, classes de support
- `bootstrap/app.php` : alias du middleware `role` + proxys de confiance (remplace le fichier d'origine)
- `config/attendance.php` : paramètres par défaut du pointage
- `database/migrations/` : users (role, matricule, pin_code), attendances, attendance_settings
- `database/seeders/DatabaseSeeder.php` : admin, borne, 2 employés, paramètres GPS
- `public/js/app-helpers.js` : CSRF, fetch, GPS, WebAuthn (base64url)
- `resources/views/` : layout, login, borne, pointage, profile-biometric, dashboard
- `routes/web.php`
- `ENV-A-AJOUTER.txt`, `AUTH-PATCH.txt`, `install.sh`

## Installation rapide

```bash
composer create-project laravel/laravel presence-app
./install.sh ./presence-app      # installe les packages et copie les fichiers
```

Puis :

1. Reporter `ENV-A-AJOUTER.txt` dans `.env` (et configurer la base MySQL).
2. Appliquer `AUTH-PATCH.txt` dans `config/auth.php`.
3. `php artisan migrate --seed`
4. Servir en **HTTPS** (obligatoire pour GPS + WebAuthn).

### Installation manuelle (sans install.sh)

```bash
composer require laragear/webauthn simplesoftwareio/simple-qrcode
php artisan vendor:publish --provider="Laragear\WebAuthn\WebAuthnServiceProvider" --tag="migrations"
# copier les dossiers de ce zip dans le projet, puis :
php artisan migrate --seed
```

## HTTPS

- Local : Laragon (SSL auto), ou tunnel `cloudflared tunnel --url http://localhost:8000` / `ngrok http 8000`.
  Mets alors `APP_URL` et `WEBAUTHN_ID` sur le domaine du tunnel (sans port).
- Production : Nginx + `certbot --nginx -d pointage.mon-domaine.com`.
- Dans `AppServiceProvider::boot()` :
  `if (app()->environment('production')) { \Illuminate\Support\Facades\URL::forceScheme('https'); }`

## Comptes de démonstration (seeder)

| Rôle | Email | Mot de passe | Matricule / PIN |
|---|---|---|---|
| Admin RH | admin@entreprise.test | Admin#2026 | ADM001 / 9999 |
| Borne | borne@entreprise.test | Borne#2026 | — |
| Employé | jean@entreprise.test | Employe#2026 | EMP001 / 1234 |
| Employé | marie@entreprise.test | Employe#2026 | EMP002 / 5678 |

Change ces mots de passe avant toute mise en production.

## Parcours de test

1. PC : connexion borne → `/borne` affiche le QR (renouvelé toutes les 20 s).
2. Téléphone (HTTPS) : connexion employé → `/profil/biometrie` → enrôler l'empreinte.
3. Scanner le QR : token → GPS → empreinte → confirmation (arrivée).
4. Rescanner plus de 5 min après : départ. Un 3e scan est refusé.
5. Borne → « Pointage de secours » avec matricule + PIN.
6. Admin → `/dashboard` : statistiques, filtres, paramètres GPS (bouton « Utiliser ma position »).

## Points à vérifier (code non exécuté lors de la génération)

- API `laragear/webauthn` : `secureRegistration()`, `secureLogin()`, `toVerify($user)`, `save([...])`, `login()`.
  Vérifie leur disponibilité dans la doc de ta version ; sinon règle `user_verification` dans `config/webauthn.php`.
- `Cache::pull` n'est parfaitement atomique que sur Redis.
- Le GPS navigateur peut être falsifié par une application de fausse position (limité par QR + passkey + empreinte).
- Les passkeys sont liées à `WEBAUTHN_ID` : changer de domaine impose de ré-enrôler les employés.
- Tailwind est chargé par CDN (démo) : compile-le avec Vite en production.
