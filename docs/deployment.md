# Checklist Deployment ke Produksi

Checklist minimal yang wajib dicek sebelum aplikasi ini di-deploy ke server produksi.

## 1. Environment (`.env`)

- [ ] `APP_ENV=production` (bukan `local`)
- [ ] `APP_DEBUG=false` — **wajib**. Kalau `true` di produksi, error 500 akan menampilkan
      stack trace lengkap (termasuk query SQL dan path server) ke user.
- [ ] `APP_KEY` sudah di-generate ulang khusus untuk produksi lewat `php artisan key:generate`.
      **Jangan** copy `APP_KEY` dari environment development/staging — key ini dipakai untuk
      enkripsi session dan data, jadi harus unik per environment.
- [ ] `APP_URL` diisi sesuai domain produksi yang sebenarnya.
- [ ] Kredensial database, mail, cache, dsb. sudah diisi sesuai environment produksi
      (bukan warisan dari `.env.example`).

`.env.example` di repo ini defaultnya `APP_ENV=local` dan `APP_DEBUG=true` — cocok untuk
development, tapi **jangan pernah** dipakai mentah-mentah sebagai `.env` produksi.

## 2. Caching konfigurasi & rute

Jalankan setelah `.env` produksi final dan setiap kali `.env`/konfigurasi berubah:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Ingat: setelah `config:cache` dijalankan, perubahan pada `.env` tidak akan terbaca lagi
sampai `php artisan config:clear` atau `config:cache` dijalankan ulang.

## 3. Permission filesystem

- [ ] Folder `storage/` writable oleh user/group yang menjalankan PHP-FPM/web server.
- [ ] Folder `bootstrap/cache/` writable oleh user/group yang sama.

```bash
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache   # sesuaikan user web server
```

## 4. Database

- [ ] `php artisan migrate --force` sudah dijalankan (flag `--force` diperlukan karena
      `APP_ENV=production`).
- [ ] Backup database sudah dibuat sebelum migrasi berjalan.

## 5. Setelah deploy

- [ ] Cek log (`storage/logs/laravel.log`) tidak muncul warning
      "APP_DEBUG aktif di production" (lihat `AppServiceProvider::boot()`).
- [ ] Akses beberapa halaman utama untuk memastikan tidak ada error 500.
