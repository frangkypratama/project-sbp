#!/usr/bin/env bash
# Dijalankan SEKALI setelah container dibuat (postCreateCommand):
# ekstensi PHP, dependensi, .env, database, data referensi & admin pertama.
set -euo pipefail
cd "$(dirname "$0")/.."

export XDEBUG_MODE=off

# Repo Yarn bawaan image memakai kunci GPG kedaluwarsa sehingga `apt-get update` gagal.
# Yarn tidak dipakai proyek ini (pakai npm), jadi repo-nya dihapus.
sudo rm -f /etc/apt/sources.list.d/yarn.list

sudo apt-get update
sudo apt-get install -y --no-install-recommends libzip-dev libpng-dev libjpeg-dev libfreetype6-dev

# `sudo` membuang variabel PHP_INI_DIR, padahal docker-php-ext-enable membutuhkannya
# untuk menulis file .ini ke conf.d.
# Ekstensi yang diwajibkan composer.lock di luar bawaan image: gd, zip, exif.
sudo env PHP_INI_DIR="$PHP_INI_DIR" XDEBUG_MODE=off docker-php-ext-configure gd --with-freetype --with-jpeg
sudo env PHP_INI_DIR="$PHP_INI_DIR" XDEBUG_MODE=off docker-php-ext-install -j"$(nproc)" gd zip exif bcmath

bash .devcontainer/setup-app.sh
