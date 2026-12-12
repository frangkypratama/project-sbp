#!/usr/bin/env bash
# Dijalankan SETIAP container dinyalakan (postStartCommand):
# selaraskan dengan kode terbaru, lalu nyalakan server di port 8000.
set -uo pipefail
cd "$(dirname "$0")/.."

bash .devcontainer/update.sh || echo "PERINGATAN: update.sh gagal, lihat pesan di atas."
bash .devcontainer/serve.sh
