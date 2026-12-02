#!/usr/bin/env bash
# Builds deploy.zip for the IONOS webspace.
#
#   ./deploy.sh
#
# The zip contains a folder "mitgliederverwaltung/" with production-only
# vendor/ and .env (copied from .env.ionos.example). If APP_KEY in that
# file is empty, a fresh key is generated for the zip.
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_NAME="mitgliederverwaltung"
OUT="$APP_DIR/deploy.zip"
ENV_SOURCE="$APP_DIR/.env.ionos.example"

for cmd in rsync zip composer php; do
    command -v "$cmd" >/dev/null || { echo "Missing tool: $cmd" >&2; exit 1; }
done
[ -f "$ENV_SOURCE" ] || { echo "Missing $ENV_SOURCE (Vorlage: cp .env.ionos.sample .env.ionos.example, dann Werte eintragen)" >&2; exit 1; }

BUILD="$(mktemp -d)"
trap 'rm -rf "$BUILD"' EXIT
TARGET="$BUILD/$APP_NAME"
mkdir -p "$TARGET"

echo "==> Copying application files"
rsync -a \
    --exclude='.git' --exclude='.claude' --exclude='.ai' --exclude='.mcp.json' \
    --exclude='node_modules' --exclude='vendor' --exclude='tests' \
    --exclude='.env' --exclude='.env.example' --exclude='.env.ionos.example' \
    --exclude='database/*.sqlite' --exclude='example' \
    --exclude='storage/logs/*' --exclude='storage/framework/sessions/*' \
    --exclude='storage/framework/cache/data/*' --exclude='storage/framework/views/*' \
    --exclude='bootstrap/cache/*.php' \
    --exclude='CLAUDE.md' --exclude='AGENTS.md' --exclude='README.md' \
    --exclude='boost.json' --exclude='package.json' --exclude='vite.config.js' \
    --exclude='phpunit.xml' --exclude='deploy.zip' --exclude='deploy.sh' \
    --exclude='DEPLOY-IONOS.md' --exclude='tools' --exclude='jverein-export' \
    "$APP_DIR/" "$TARGET/"

echo "==> Installing production dependencies"
(
    cd "$TARGET"
    composer install --no-dev --optimize-autoloader --no-interaction --no-scripts --quiet
    php artisan package:discover --quiet
)

echo "==> Creating .env"
cp "$ENV_SOURCE" "$TARGET/.env"
if ! grep -Eq '^APP_KEY=.+' "$TARGET/.env"; then
    KEY="$(cd "$TARGET" && php artisan key:generate --show)"
    if grep -q '^APP_KEY=' "$TARGET/.env"; then
        sed -i "s|^APP_KEY=.*|APP_KEY=$KEY|" "$TARGET/.env"
    else
        echo "APP_KEY=$KEY" >> "$TARGET/.env"
    fi
    echo "    generated new APP_KEY"
fi

echo "==> Setting permissions"
find "$TARGET" -type d -exec chmod 755 {} +
find "$TARGET" -type f -exec chmod 644 {} +
chmod 755 "$TARGET/artisan"
chmod -R 775 "$TARGET/storage" "$TARGET/bootstrap/cache"
chmod 644 "$TARGET/.env"

echo "==> Creating $OUT"
rm -f "$OUT"
(cd "$BUILD" && zip -qr "$OUT" "$APP_NAME")

echo "Done: $(du -h "$OUT" | cut -f1), $(unzip -l "$OUT" | tail -1 | awk '{print $2}') files"
echo
echo "On the server:"
echo "  unzip deploy.zip && cd $APP_NAME"
echo "  php8.3-cli artisan migrate --force --seed"
echo "Note: the zip contains .env with secrets, do not share it."
