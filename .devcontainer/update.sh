#!/usr/bin/env bash
# Menyelaraskan dependensi, aset & database dengan kode terbaru.
# Dipanggil otomatis setelah `git pull` (.githooks/post-merge) dan saat container start.
# Hanya mengerjakan bagian yang berubah; `--paksa` mengerjakan semuanya.
set -euo pipefail
cd "$(dirname "$0")/.."

export XDEBUG_MODE=off
CATATAN=storage/app/devcontainer-update
mkdir -p "$CATATAN"
PAKSA=${1:-}

# berubah <nama> <file...>: true bila isi file berbeda dari saat terakhir dicatat.
berubah() {
    local nama=$1; shift
    local baru; baru=$(cat "$@" 2>/dev/null | sha1sum | cut -c1-40)
    if [ "$PAKSA" = "--paksa" ] || [ "$(cat "$CATATAN/$nama" 2>/dev/null)" != "$baru" ]; then
        echo "$baru" > "$CATATAN/$nama.baru"; return 0
    fi
    return 1
}
catat() { mv "$CATATAN/$1.baru" "$CATATAN/$1"; }

if berubah composer composer.lock; then
    echo "→ composer install"; composer install --no-interaction; catat composer
fi

if berubah npm package-lock.json; then
    echo "→ npm ci"; npm ci; catat npm
fi

if berubah aset package-lock.json vite.config.js $(find resources/css resources/js -type f | sort) || [ ! -f public/build/manifest.json ]; then
    echo "→ npm run build"; npm run build; [ -f "$CATATAN/aset.baru" ] && catat aset
fi

if [ -f .env ] && grep -q "^APP_KEY=base64:" .env; then
    php artisan migrate --force --no-interaction
    php artisan optimize:clear --no-interaction >/dev/null
fi
