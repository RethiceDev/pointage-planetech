#!/usr/bin/env bash
# Usage : ./install.sh /chemin/vers/ton-projet-laravel
set -euo pipefail

TARGET="${1:-}"
if [ -z "$TARGET" ] || [ ! -f "$TARGET/artisan" ]; then
  echo "Usage : $0 /chemin/vers/projet-laravel (le dossier doit contenir 'artisan')"
  exit 1
fi

HERE="$(cd "$(dirname "$0")" && pwd)"

echo "==> Installation des packages"
( cd "$TARGET" && composer require laragear/webauthn simplesoftwareio/simple-qrcode )

echo "==> Publication de la migration WebAuthn"
( cd "$TARGET" && php artisan vendor:publish --provider="Laragear\WebAuthn\WebAuthnServiceProvider" --tag="migrations" )

echo "==> Copie des fichiers de l'application"
cp -r "$HERE/app/."         "$TARGET/app/"
cp -r "$HERE/config/."      "$TARGET/config/"
cp -r "$HERE/database/."    "$TARGET/database/"
cp -r "$HERE/public/."      "$TARGET/public/"
cp -r "$HERE/resources/."   "$TARGET/resources/"
cp    "$HERE/routes/web.php"   "$TARGET/routes/web.php"
cp    "$HERE/bootstrap/app.php" "$TARGET/bootstrap/app.php"

echo
echo "Fichiers copiés. Reste à faire MANUELLEMENT :"
echo "  1. Reporter ENV-A-AJOUTER.txt dans ton .env"
echo "  2. Appliquer AUTH-PATCH.txt dans config/auth.php"
echo "  3. php artisan migrate --seed"
echo "  4. Servir le site en HTTPS (voir README.md)"
