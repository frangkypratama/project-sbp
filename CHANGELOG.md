# Changelog

## 2026-12-14

### Ditambahkan
- `php artisan p2:admin`: membuat akun admin baru dari terminal, atau menjadikan akun yang sudah ada admin dan
  mereset password-nya (untuk memulihkan akses admin).

## 2026-12-12 (lanjutan) — Devcontainer siap pakai

### Ditambahkan
- Devcontainer menyiapkan aplikasi sampai bisa login: `.env`, build aset, `p2:install`, admin pengembangan
  (`storage/app/devcontainer-admin.txt`), server otomatis menyala di port 8000 setiap container start.
- Hook `post-merge`: setelah `git pull`, dependensi/aset/database diselaraskan otomatis (hanya bagian yang berubah).

### Diubah
- Devcontainer memakai PHP 8.3 (sama dengan CI) dan `npm ci`; ekstensi `pcntl`/`pdo_sqlite` tidak lagi di-compile
  (`pcntl` tidak diwajibkan paket mana pun; `pdo_sqlite` sudah ada di image).

### Diperbaiki
- `p2:install` di database baru tidak menjalankan `RoleSeeder`, karena role admin & user sudah dibuat migration,
  sehingga role `user` tidak punya satu pun permission (0 dari 20). Menjalankan ulang `p2:install` memperbaiki
  instalasi yang terlanjur terkena.

## 2026-12-12 — Siap dipakai kantor lain

### Ditambahkan
- **Profil Kantor** (System → Profil Kantor): nama kantor, kop surat, kota tanda tangan, kode nomor dokumen,
  jabatan kepala seksi, lokasi tugas dan logo diatur dari aplikasi. Sebelumnya tertulis langsung di 36 view,
  7 model dan 1 controller.
- **Referensi Kota/Kecamatan**: daftar lokasi penindakan form SBP diatur dari aplikasi (permission `ref-lokasi`).
- **`php artisan p2:install`**: instalasi dalam satu perintah (migrasi, data referensi, Profil Kantor, admin pertama).
- Contoh isian profil: `docs/profil-kantor.contoh.json`.

### Diubah
- Password awal akun (user baru, akun dari Data Petugas, reset password) kini **acak** dan **wajib diganti**
  saat login pertama; sebelumnya sama dengan NIP. Akun lama yang password-nya masih NIP ikut diwajibkan ganti.
  Password baru minimal 8 karakter, berbeda dari password lama dan bukan NIP.
- Ikon, Select2, jQuery, Chart.js, Litepicker, pdf.js dan daftar negara disimpan di `public/vendor/`
  (tidak lagi dari CDN). Chart.js (4.6.3) dan Litepicker (2.0.12) kini dipin versinya.
- Grafik bulanan dashboard tidak lagi memakai fungsi khusus SQLite; test suite lulus di SQLite, MariaDB dan
  PostgreSQL 16.

### Diperbaiki
- Laporan WhatsApp LPT menampilkan `&quot;` alih-alih tanda kutip.
- `DatabaseSeeder` tidak memanggil seeder pangkat/golongan, pelanggaran dan tarif cukai, sehingga instalasi baru
  tidak punya data tersebut. Seeder-seeder ini kini hanya mengisi tabel yang masih kosong.

### Catatan pembaruan
- Nilai awal Profil Kantor = identitas KPPBC TMP C Banda Aceh dan isi awal Referensi Kota/Kecamatan = daftar lama,
  sehingga instalasi Banda Aceh yang sudah berjalan menghasilkan dokumen yang sama setelah `php artisan migrate`.
