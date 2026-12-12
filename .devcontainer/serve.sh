#!/usr/bin/env bash
# Menyalakan `php artisan serve` di background (port 8000) bila belum berjalan.
# Log: storage/logs/serve.log
cd "$(dirname "$0")/.."

if (exec 3<>/dev/tcp/127.0.0.1/8000) 2>/dev/null; then
    echo "Server sudah berjalan di port 8000."
    exit 0
fi

# setsid + nohup: proses tetap hidup setelah skrip hook ini selesai.
XDEBUG_MODE=off setsid nohup php artisan serve --host=0.0.0.0 --port=8000 \
    > storage/logs/serve.log 2>&1 < /dev/null &

for _ in $(seq 1 20); do
    if (exec 3<>/dev/tcp/127.0.0.1/8000) 2>/dev/null; then
        echo "Server berjalan: http://localhost:8000 (log: storage/logs/serve.log)"
        exit 0
    fi
    sleep 0.5
done
echo "Server belum merespons; lihat storage/logs/serve.log"
exit 1
