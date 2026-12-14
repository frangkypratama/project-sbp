# Sistem Informasi P2 — SBP

Aplikasi web (Laravel 12) untuk administrasi kegiatan **Pengawasan dan Penindakan (P2)** di kantor Bea dan Cukai:
pemeriksaan badan, Surat Bukti Penindakan (SBP) beserta berita acaranya, LPT, pencacahan barang bukti,
rangkaian penelitian (LPHP → LP → LPP → LPF → SPLIT → LHP), dan cetak PDF siap tanda tangan.

Awalnya dibuat untuk KPPBC TMP C Banda Aceh. Identitas kantor (nama, kop surat, kode nomor dokumen, logo,
kota/kecamatan wilayah kerja) **tidak tertulis di kode**, melainkan diatur dari aplikasi, sehingga kantor lain
dapat memakainya tanpa mengubah kode.

Panduan pemakaian bergambar: [`docs/Panduan-Aplikasi-P2-Banda-Aceh.pdf`](docs/Panduan-Aplikasi-P2-Banda-Aceh.pdf)
(tangkapan layar memakai profil Banda Aceh dan dibuat sebelum fitur Profil Kantor). Rincian teknis per modul:
[`blueprint.md`](blueprint.md).

## Fitur utama

| Modul | Isi |
|---|---|
| Pemeriksaan Badan | BA pemeriksaan badan + cetak PDF |
| SBP | Penomoran otomatis SBP & BA (riksa, tegah, segel), saksi, BAST, BA musnah, label barang, checklist berkas |
| LPT | Laporan pelaksanaan tugas, foto, laporan WhatsApp |
| Pencacahan | BA pencacahan per barang (termasuk barang kena cukai), foto, PDF gabungan |
| Penelitian | LPHP, LP, LPP, LPF, SPLIT, LHP berantai + cetak gabungan |
| Referensi | Petugas, pelanggaran, satuan, jenis barang, surat perintah, tarif cukai, penandatangan default, kota/kecamatan |
| System (admin) | Profil Kantor, user & role/permission, log aktivitas, cache, database explorer |

## Persyaratan

- PHP 8.2 atau lebih baru dengan ekstensi `mbstring`, `dom`, `xml`, `fileinfo`, `curl`, `gd`, `zip`, `bcmath`, `intl`,
  dan `pdo_sqlite` (atau `pdo_mysql` / `pdo_pgsql`)
- Composer 2
- Node.js 20+ dan npm (hanya untuk membangun aset CSS/JS)
- Database: SQLite (bawaan). Test suite juga lulus di MariaDB dan PostgreSQL 16.

Aplikasi tidak membutuhkan akses internet saat berjalan: seluruh library tampilan (ikon, Select2, Chart.js,
pdf.js, dll.) sudah ada di `public/vendor/`.

## Instalasi

```bash
git clone https://github.com/frangkypratama/project-sbp.git
cd project-sbp

composer install
npm ci && npm run build

cp .env.example .env        # sesuaikan bila perlu, lihat bagian Konfigurasi
php artisan key:generate

php artisan p2:install      # interaktif: database, data referensi, Profil Kantor, akun admin
php artisan serve           # buka http://127.0.0.1:8000 lalu login dengan NIP admin
```

`p2:install` menjalankan migrasi, mengisi data referensi (role, permission, satuan, jenis barang, pangkat/golongan,
pelanggaran, tarif cukai, kota/kecamatan contoh), menanyakan isian Profil Kantor, lalu membuat akun admin pertama.
Perintah ini aman dijalankan ulang: data yang sudah ada tidak ditimpa dan admin hanya dibuat bila belum ada.

Tanpa interaksi (mis. untuk skrip deploy):

```bash
cp docs/profil-kantor.contoh.json profil-kantor.json   # lalu edit isinya
php artisan p2:install --no-interaction \
    --profil=profil-kantor.json \
    --admin-nip=199001012020121001 --admin-nama="Nama Admin"
```

Bila `--admin-password` tidak diberikan, password admin dibuat acak, ditampilkan sekali di terminal, dan wajib
diganti saat login pertama.

## Devcontainer (VS Code / GitHub Codespaces)

Buka repo dengan **Reopen in Container** (VS Code) atau **Create codespace** (GitHub). Semuanya berjalan otomatis:

| Kapan | Skrip | Yang dikerjakan |
|---|---|---|
| Container dibuat (sekali) | `.devcontainer/post-create.sh` | Ekstensi PHP gd/zip/exif/bcmath, `composer install`, `npm ci`, `npm run build`, `.env` + `APP_KEY`, `php artisan p2:install`, akun admin pengembangan |
| Container dinyalakan | `.devcontainer/post-start.sh` | Menyelaraskan dependensi & database, lalu menyalakan server di port 8000 |
| Terminal dibuka | `.devcontainer/info.sh` | Menampilkan alamat aplikasi dan login admin pengembangan |
| Setelah `git pull` | `.githooks/post-merge` → `.devcontainer/update.sh` | `composer install` / `npm ci` / `npm run build` **hanya bila** file terkait berubah, lalu `php artisan migrate` |

Login admin pengembangan: NIP `admin`, password acak yang tersimpan di `storage/app/devcontainer-admin.txt`
(tidak ikut git). Akun ini hanya untuk pengembangan.

- Server mati: `bash .devcontainer/serve.sh` (log di `storage/logs/serve.log`).
- Setelah pull di luar devcontainer, atau bila hook tidak aktif: `bash .devcontainer/update.sh`.
- Perubahan pada `devcontainer.json` atau `post-create.sh` baru berlaku setelah **Rebuild Container**.

## Akun admin dari terminal

```bash
php artisan p2:admin                                          # interaktif: tanya NIP, nama, password
php artisan p2:admin 199001012020121001 --nama="Nama Admin"   # password acak, wajib diganti saat login
php artisan p2:admin 199001012020121001 --nama="Nama Admin" --password="minimal8karakter"
php artisan p2:admin 199001012020121001 --timpa               # NIP sudah ada: jadikan admin & reset password
```

Bila NIP sudah dipakai, perintah ini bertanya dulu sebelum menjadikannya admin dan mereset password-nya. Cara ini
dipakai untuk memulihkan akses bila password admin terlupa. Tanpa terminal interaktif, perubahan itu hanya
dilakukan bila memakai `--timpa`.

## Menyesuaikan untuk kantor Anda

Setelah login sebagai admin:

1. **System → Profil Kantor**: nama kanwil & kantor, alamat & kontak (kop surat), kota tempat tanda tangan,
   **kode nomor kantor** (mis. `KBC.0102`, dipakai nomor SBP & LPT) dan **kode nomor seksi** (mis. `KBC.010202`,
   dipakai BA, LPHP s.d. LHP), jabatan kepala seksi, lokasi tugas, dan **logo kop** (PNG/JPG, maks. 2 MB).
   Halaman ini menampilkan contoh nomor dokumen dengan kode yang diisi.
2. **Referensi → Referensi Kota/Kecamatan**: ganti daftar contoh (wilayah Banda Aceh) dengan kota/kabupaten dan
   kecamatan wilayah kerja kantor Anda. Daftar ini dipakai dropdown lokasi penindakan di form SBP.
3. **Referensi → Data Petugas**, **Surat Perintah**, **Penandatangan**: isi data pegawai dan penandatangan default.
4. **System → User Management / Role Management**: buat akun petugas dan atur hak aksesnya. Password awal setiap
   akun dibuat acak, ditampilkan sekali ke admin, dan wajib diganti pemiliknya saat login pertama.
5. **Zona waktu**: kantor di zona WITA/WIT mengisi `APP_TIMEZONE=Asia/Makassar` atau `APP_TIMEZONE=Asia/Jayapura`
   di `.env` (bawaan `Asia/Jakarta`).

Nomor dokumen yang sudah tersimpan tidak berubah bila kode nomor di Profil Kantor diganti; hanya dokumen baru
yang memakai kode baru.

## Konfigurasi `.env`

| Kunci | Bawaan | Keterangan |
|---|---|---|
| `APP_TIMEZONE` | `Asia/Jakarta` | Zona waktu tanggal/jam dokumen |
| `DB_CONNECTION` | `sqlite` | Untuk MySQL/MariaDB/PostgreSQL isi juga `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` |
| `APP_ENV`, `APP_DEBUG` | `local`, `true` | **Produksi wajib** `production` dan `false` |

Checklist sebelum dipakai di server produksi (`.env`, cache konfigurasi & rute, izin folder, database, langkah
setelah deploy): [`docs/deployment.md`](docs/deployment.md).

## Memperbarui instalasi yang sudah berjalan

```bash
git pull
composer install
npm ci && npm run build
php artisan p2:install --no-interaction   # hanya menjalankan migrasi & seeder yang belum; data lama aman
php artisan optimize:clear
```

Daftar perubahan: [`CHANGELOG.md`](CHANGELOG.md).

## Pengujian

```bash
npm run build          # feature test merender view yang memakai @vite
php artisan test       # unit + feature test (SQLite in-memory)
vendor/bin/pint --test tests
```

Test browser (Laravel Dusk, butuh Chrome): `php artisan dusk` — lihat [`blueprint.md`](blueprint.md) §11.9.

## Lisensi

Belum ditentukan oleh pemilik repositori.
