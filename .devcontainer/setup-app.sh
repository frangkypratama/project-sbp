#!/usr/bin/env bash
# Bagian aplikasi dari post-create (tanpa sudo, bisa dijalankan ulang kapan saja):
# dependensi, .env, database, data referensi, admin pertama, git hook.
set -euo pipefail
cd "$(dirname "$0")/.."

export XDEBUG_MODE=off
FILE_ADMIN=storage/app/devcontainer-admin.txt

bash .devcontainer/update.sh --paksa   # composer install, npm ci, npm run build

[ -f .env ] || cp .env.example .env
grep -q "^APP_KEY=base64:" .env || php artisan key:generate --no-interaction --ansi

# Admin pertama khusus lingkungan pengembangan. Password acak disimpan di file
# yang tidak ikut git (storage/app/*) dan ditampilkan tiap terminal dibuka.
ADMIN_NIP=admin
ADMIN_PASSWORD="$(LC_ALL=C tr -dc 'A-HJ-NP-Za-km-z2-9' < /dev/urandom | head -c 12 || true)"
HASIL=$(php artisan p2:install --no-interaction --admin-nip="$ADMIN_NIP" \
    --admin-nama="Admin Pengembangan" --admin-password="$ADMIN_PASSWORD")
echo "$HASIL"
if grep -q "Akun admin dibuat" <<< "$HASIL"; then
    (umask 077; printf 'NIP: %s\nPassword: %s\n' "$ADMIN_NIP" "$ADMIN_PASSWORD" > "$FILE_ADMIN")
fi

# Setelah `git pull`, jalankan update.sh otomatis (lihat .githooks/post-merge).
git config core.hooksPath .githooks
