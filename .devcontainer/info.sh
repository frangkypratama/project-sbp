#!/usr/bin/env bash
# Ditampilkan setiap VS Code tersambung ke container (postAttachCommand).
cd "$(dirname "$0")/.."
echo "Aplikasi P2: http://localhost:8000"
if [ -f storage/app/devcontainer-admin.txt ]; then
    echo "Login admin pengembangan (ganti/hapus untuk pemakaian sungguhan):"
    sed 's/^/  /' storage/app/devcontainer-admin.txt
fi
echo "Server mati? jalankan: bash .devcontainer/serve.sh"
