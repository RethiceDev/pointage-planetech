# Mise à jour pointage-planetech : QR dynamique direct (sans GPS ni biométrie)

Ce dossier est une MISE À JOUR : copie ces fichiers par-dessus ton projet (mêmes chemins),
puis supprime les fichiers listés dans SUPPRIMER.txt.

## Ordre de déploiement (tout dans le même commit pour que GitHub Actions déploie un état cohérent)

1. Copier les fichiers de ce dossier dans le dépôt.
2. `git rm` des fichiers de SUPPRIMER.txt.
3. `composer remove laragear/webauthn` (met à jour composer.json et composer.lock : commite les deux).
4. config/auth.php : appliquer AUTH-PATCH.txt (provider "eloquent").
5. Nettoyer le .env du VPS selon ENV-A-AJOUTER.txt.
6. Commit + push : la pipeline déploie.

## Commandes sur le VPS (si ta pipeline ne les fait pas déjà)

```bash
cd /var/www/pointage-planetech
composer install --no-dev --optimize-autoloader
php artisan migrate --force          # additif : rend office_latitude/office_longitude facultatives
php artisan db:seed --class=DatabaseSeeder --force   # optionnel, idempotent (voir ci-dessous)
php artisan optimize:clear
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo systemctl reload php8.3-fpm     # adapte la version PHP
```

Ne JAMAIS lancer `migrate:fresh`, `migrate:refresh` ou `db:wipe` en production.

## Ce que change la migration

`2026_11_28_000001_simplify_attendance_settings_for_qr_only.php` : seules `office_latitude` et
`office_longitude` deviennent NULLABLE (sinon la création de la ligne de paramètres échouerait sans GPS).
Aucune colonne ni donnée n'est supprimée : l'historique `check_in_distance` / `check_out_distance`
et la table `webauthn_credentials` restent en base, inutilisés.

## Seeder

`updateOrCreate` sur l'email : nom et rôle sont toujours remis à jour ; mot de passe, matricule et PIN
ne sont écrits qu'à la création du compte. Les mots de passe déjà changés en production ne sont donc
jamais écrasés. Le compte stecie@entreprise.test est créé avec matricule EMP003, PIN 2468 et mot de passe
Employe#2026 SEULEMENT s'il n'existe pas encore : adapte ces valeurs à ton projet.

## Règle des 6 heures

Je ne connais pas ta règle exacte : j'ai implémenté `ATTENDANCE_CHECKOUT_MIN_MINUTES` (défaut 360).
Avant ce délai, un second scan est un doublon (rien n'est modifié, l'employé voit "Présent" avec l'arrivée
existante). Après ce délai, il enregistre le départ. Pour tester le départ en local : mets 2 dans le .env.

## Flux

Borne /borne (QR SVG, 20 s, usage unique) -> employé connecté scanne -> GET /pointage?token=...
-> Cache::pull + enregistrement -> redirection /pointage/confirmation ("Présent", nom, matricule, heures).
