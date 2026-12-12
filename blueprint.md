# Blueprint Aplikasi — Sistem Informasi P2 (SBP)

## 1. Ringkasan Proyek

Aplikasi berbasis **Laravel 12** untuk mendukung administrasi dan dokumentasi kegiatan **Pengawasan dan Penindakan (P2)** Kantor Bea Cukai. Awalnya dibuat untuk KPPBC TMP C Banda Aceh (KBC.0102); sejak Profil Kantor (§11.10) identitas kantor tidak lagi tertulis di kode sehingga dapat dipakai kantor lain. Aplikasi ini menangani seluruh siklus dokumen sejak penindakan barang terjadi hingga barang tersebut selesai diproses secara hukum: pemeriksaan badan, pembuatan Surat Bukti Penindakan (SBP) beserta berkas turunannya, pelaporan pelaksanaan tugas, serah terima barang, pencacahan/inventarisasi rinci barang bukti, **rangkaian penelitian penyidikan (LPHP → LP → LPP → LPF → SPLIT → LHP)**, sampai pencetakan berbagai Berita Acara (BA) dalam format PDF siap tanda tangan.

Karakteristik utama:
- **Login wajib, berbasis peran (role) & izin (permission) granular.** Hampir seluruh route dibungkus middleware `auth`; login memakai NIP (bukan email) sebagai username. Lihat §3 untuk detail lengkap.
- **Database:** SQLite (`DB_CONNECTION=sqlite`) sebagai bawaan, cocok untuk deployment single-instance/internal. Seluruh test juga lulus di PostgreSQL 16 dan MariaDB.
- **UI:** Template admin **CoreUI** (Bootstrap-based) dengan Blade templating, jQuery untuk interaksi form dinamis (modal, AJAX, dropdown berantai). Sidebar dirender kondisional sesuai permission user yang login (§2).
- **Zona waktu aplikasi:** `APP_TIMEZONE`, bawaan `Asia/Jakarta` (GMT+7); kantor di zona WITA/WIT mengganti ke `Asia/Makassar`/`Asia/Jayapura` — lihat §11.6.
- **Aset pihak ketiga lokal:** CoreUI Icons, Select2, jQuery, Chart.js, Litepicker, pdf.js dan daftar negara disimpan di `public/vendor/` (tidak memakai CDN), sehingga aplikasi tetap berfungsi tanpa akses internet.
- **Pencetakan dokumen:** kombinasi **barryvdh/laravel-dompdf** (render Blade → PDF; ukuran kertas efektif ~215mm × 330mm ditentukan CSS `@page` di tiap template, bukan parameter `setPaper()` di controller PHP — lihat catatan penting di §5.5) dan **setasign/fpdi** (menggabungkan beberapa PDF hasil render menjadi satu dokumen — dipakai pada cetak Pencacahan dan pada cetak gabungan Berkas Penyidikan LPP+LPF+SPLIT+LHP, lihat §6.5).
- **Upload foto:** seluruh foto dikelola oleh **Spatie MediaLibrary** (tabel `media`), disimpan di disk `local` (privat, tidak bisa diakses langsung via URL publik) dan disajikan lewat route khusus yang stream isi file dengan header `Content-Type` sesuai mime aslinya. Penyimpanan manual generasi lama (`LptPhoto`/`PencacahanPhoto`) sudah dihapus.
- **Kompresi gambar otomatis:** `PhotoUploadService` (pakai `intervention/image`) mengecilkan foto yang lebih besar dari ambang batas (300 KB) secara bertahap (resize + turunkan kualitas JPEG) sebelum disimpan.
- **Export Excel:** `maatwebsite/excel` untuk data SBP.
- **Audit trail:** setiap create/update/delete pada model bisnis, serta login/logout/login gagal, tercatat otomatis ke tabel `activity_logs` (§3.5).
- **Cache:** driver `database`; dipakai untuk cache data referensi dan ringkasan permission per role, agar tidak query berulang tiap request (§11.7).
- **Halaman "Database Explorer"** bawaan aplikasi (khusus admin): memperlihatkan seluruh tabel database dan isinya langsung dari browser — alat bantu debug/administrasi data tanpa perlu akses terminal/DB client, tapi juga berarti **seluruh isi database bisa dibuka siapa pun yang memiliki akun admin** (lihat catatan keamanan di §13).

## 2. Struktur Navigasi (Sidebar)

Sidebar (`resources/views/layouts/sidebar.blade.php`) dirender kondisional — setiap grup menu hanya tampil jika user yang login memiliki permission terkait (`auth()->user()->hasPermission('<key>')`), atau `isAdmin()` untuk grup System.

| Grup | Menu | Route | Permission dibutuhkan |
|---|---|---|---|
| — | Dashboard | `dashboard` | (semua user login) |
| Pemeriksaan | Pemeriksaan Badan | `pemeriksaan-badan.index` | `pemeriksaan-badan` |
| Penindakan | Input SBP | `sbp.create` | `sbp` |
| Penindakan | Data SBP | `sbp.index` | `sbp` |
| Penindakan | Data LPT | `lpt.index` | `lpt` |
| Pencacahan | Berita Acara Pencacahan | `pencacahan.index` | `pencacahan` |
| Penelitian Penindakan | LPHP | `lphp.index` | `lphp` |
| Penelitian Penindakan | Laporan Pelanggaran (LP) | `lp.index` | `lp` |
| Penelitian Perkara | LPP | `lpp.index` | `lpp` |
| Penelitian Perkara | LPF | `lpf.index` | `lpf` |
| Penelitian Perkara | SPLIT | `split.index` | `split` |
| Penelitian Perkara | LHP | `lhp.index` | `lhp` |
| Referensi | Data Petugas | `petugas.index` | `petugas` |
| Referensi | Referensi Pelanggaran | `ref-pelanggaran.index` | `ref-pelanggaran` |
| Referensi | Referensi Satuan | `ref-satuan.index` | `ref-satuan` |
| Referensi | Referensi Jenis Barang | `ref-jenis-barang.index` | `ref-jenis-barang` |
| Referensi | Referensi Surat Perintah | `surat-perintah.index` | `surat-perintah` |
| Referensi | Referensi Tarif Cukai | `ref-tarif-cukai.index` | `ref-tarif-cukai` |
| Referensi | Referensi Penandatangan | `ref-penandatangan.index` | `ref-penandatangan` |
| System | Database | `database.database` | admin saja |
| System | Log Aktivitas | `activity-log.index` | admin saja |
| System | User Management | `user-management.index` | admin saja |
| System | Role Management | `role-management.index` | admin saja |
| System | Cache | `system-cache.index` | admin saja |

## 3. Autentikasi & Otorisasi

Seluruh aplikasi (kecuali halaman login dan health check `/up`) hanya bisa diakses setelah login. Sistem ini **dibangun sendiri** (bukan Laravel Breeze/Fortify/Jetstream, bukan `spatie/laravel-permission`), memanfaatkan guard session bawaan Laravel.

### 3.1 Login

**Controller:** `app/Http/Controllers/Auth/AuthenticatedSessionController.php` · **View:** `resources/views/auth/login.blade.php`

- Login memakai **NIP** (bukan email) sebagai username — `Auth::attempt(['nip' => ..., 'password' => ...])` pada guard `web`. NIP dinormalisasi (spasi dihapus) sebelum dicocokkan.
- **Rate limiting login** (khusus endpoint ini, bukan global): maksimum **5 percobaan / 60 detik**, kunci throttle = `nip|ip_address` (kombinasi NIP+IP, agar satu NIP yang diserang tidak ikut mengunci NIP lain di jaringan yang sama). Percobaan gagal tercatat sebagai `ActivityLog` action `login_failed`; berhasil → `login`.
- Logout (`destroy()`): invalidasi session + regenerasi CSRF token, tercatat sebagai `ActivityLog` action `logout`.
- Route `/login` (GET/POST) dibungkus `Route::middleware('guest')`; hampir semua route lain (dashboard, SBP, seluruh modul penindakan/penelitian, referensi, database explorer, user/role management, activity log, system cache, endpoint AJAX seperti `/lokasi/kecamatan` dan `/api/sbp/{id}`) berada dalam satu `Route::middleware('auth')->group(...)` besar di `routes/web.php`.

### 3.2 User, Role & Permission

**Model:** `User`, `Role`, `Permission` (`app/Models/`).

- `User` **belongsTo** `Role` (satu role per user, kolom `role_id` — bukan many-to-many) dan **belongsTo** `Petugas` (opsional, `petugas_id`, untuk menghubungkan akun login ke data petugas).
- `Role` **hasMany** `User`, dan **belongsToMany** `Permission` lewat tabel pivot `permission_role`. Kolom `Role.is_admin` (boolean) menandai role admin — role admin **selalu lolos** semua pengecekan permission (bypass matrix), tanpa perlu daftar permission eksplisit.
- `User::hasPermission($key)` dan `User::isAdmin()` membaca lewat `Role::cachedSummary($roleId)` (cache, lihat §11.7), bukan query langsung setiap kali dipanggil.
- **Migrasi dari skema lama:** kolom string `role` (`admin`/`user`) yang lama di tabel `users` sudah dimigrasikan ke FK `role_id` (migration `..._migrate_users_role_to_role_id.php`), otomatis membuat role `admin`/`user` bila belum ada.

**Middleware permission** (`app/Http/Middleware/`):
- `EnsurePermission` (alias `permission:<key>`) — cek `$user->hasPermission($key)`; admin selalu lolos.
- `EnsureUserIsAdmin` (alias `admin`) — cek `$user->isAdmin()`. Dipakai khusus untuk User Management, Role Management, Activity Log, System Cache, dan Database Explorer — **disengaja** memakai gate `admin` (bukan `permission:xxx`) agar role custom manapun tidak bisa dinaikkan untuk mengakses fitur administrasi sistem ini.
- Kedua alias didaftarkan di `bootstrap/app.php`.

**Daftar permission** (`database/seeders/PermissionSeeder.php`) — 19 key, satu per modul: `pemeriksaan-badan`, `sbp`, `lpt`, `pencacahan`, `lphp`, `lp`, `lpp`, `lpf`, `split`, `lhp`, `petugas`, `ref-pelanggaran`, `ref-satuan`, `ref-jenis-barang`, `surat-perintah`, `ref-tarif-cukai`, `ref-penandatangan`, `bast`, `bariksa-badan`. Permission `database` sudah dihapus (kini admin saja). `ref-penandatangan` juga dibuat oleh migration sehingga instalasi yang sudah berjalan **tidak perlu** menjalankan `RoleSeeder` (seeder itu menimpa permission role `user`); awalnya hanya admin yang punya akses.

**`RoleSeeder`** membuat 2 role dasar via `updateOrCreate`:
- `admin` (`is_admin=true`) — permission-nya di-sync ke kosong (`[]`) karena admin memang bypass matrix permission.
- `user` (`is_admin=false`) — di-sync ke **seluruh** permission yang terdaftar, supaya user lama tidak kehilangan akses saat sistem role diaktifkan; admin bisa mempersempit lewat halaman Role Management setelahnya.

**Halaman manajemen** (khusus admin):
- `RoleController` — CRUD role: buat role baru (slug otomatis dari label), sync permission, role `is_admin` tidak bisa dihapus atau permission-nya diubah lewat form, role yang masih dipakai user tidak bisa dihapus.
- `UserController` — CRUD user: password awal **acak 10 karakter** (`User::aturPasswordAwal()`), ditampilkan sekali ke admin lewat flash `password_awal`; `resetPassword` membuat password acak baru. Kolom `users.must_change_password` + middleware `EnsurePasswordChanged` memaksa user mengganti password (min. 8 karakter, beda dari password lama, bukan NIP) sebelum bisa membuka menu lain. Akun dari Data Petugas (`buat_user`) diperlakukan sama. Controller ini juga tidak bisa menurunkan role akun sendiri atau menghapus akun sendiri.

### 3.3 Rate Limiter

Implementasi manual di `AuthenticatedSessionController` (§3.1) — **hanya untuk endpoint login**, bukan `RateLimiter::for(...)` global maupun `RouteServiceProvider` (Laravel 12 sudah tidak memakai provider itu). Tidak ada rate limiting untuk route lain (form CRUD, API internal, dll).

### 3.4 Setup Awal (Ayam-Telur)

`php artisan p2:install` (`App\Console\Commands\P2Install`) menyiapkan instalasi dalam satu perintah: migrasi → data referensi → Profil Kantor (interaktif, atau dari file JSON `--profil=`, contoh `docs/profil-kantor.contoh.json`) → akun admin pertama (`--admin-nip`, `--admin-nama`, `--admin-password`; tanpa password dibuat acak & wajib diganti). Aman dijalankan ulang: `DatabaseSeeder` (termasuk `RoleSeeder` yang me-*sync* permission role) hanya dijalankan bila tabel `roles` masih kosong; pada instalasi lama hanya seeder referensi yang dijalankan (masing-masing hanya mengisi tabel kosong), dan admin hanya dibuat bila belum ada admin.

### 3.5 Activity Log (Audit Trail)

**Model:** `ActivityLog` · **Trait:** `app/Traits/LogsActivity.php` · **Controller:** `ActivityLogController` (`/activity-log`, khusus admin).

- Trait `LogsActivity` di-hook ke event Eloquent (`created`, `updating`+`updated`, `deleted`) — untuk update, menyimpan snapshot atribut sebelum perubahan agar hanya kolom yang benar-benar berubah yang direkam sebagai `old`/`new` di kolom `changes` (JSON). Kolom sensitif (`password`, `remember_token`, timestamp) tidak ikut dicatat.
- Dipakai di hampir semua model bisnis: `User`, `Role`, `Sbp`, `Bast`, `Saksi`, `Petugas`, `Lpt`, `Pencacahan`, `Lphp`, `Lp`, `Lpp`, `Lpf`, `Split`, `Lhp`, `PemeriksaanBadan`, `SuratPerintah`, dan seluruh model referensi (`RefPelanggaran`, `RefSatuan`, `RefJenisBarang`, `RefTarifCukai`, `PangkatGolongan`, `RefPenandatangan`).
- Event `login`/`logout`/`login_failed` dicatat manual di `AuthenticatedSessionController` (bukan lewat trait, karena bukan model event Eloquent biasa).
- Halaman index bisa difilter per user, action, subject type, dan rentang tanggal; paginasi 25/halaman.

## 4. Dashboard

**Controller:** `DashboardController` · **View:** `dashboard.blade.php`

Halaman ringkasan berbasis data SBP, menampilkan:
- **Widget angka:** total SBP, total Petugas, jumlah kasus **Cukai** (jenis barang: Hasil Tembakau, Minuman Mengandung Etil Alkohol, Etil Alkohol) vs jumlah kasus **Kepabeanan** (selain itu).
- **Pie chart** — distribusi SBP per jenis barang.
- **Bar chart** — Top 5 Kota lokasi penindakan.
- **Bar chart** — Top 5 Kecamatan lokasi penindakan.
- **Line/tren chart** — jumlah penindakan per bulan (agregasi `strftime` khusus SQLite).

## 5. Modul: SBP (Surat Bukti Penindakan)

Modul inti aplikasi. **Model:** `Sbp` (soft delete), `Saksi` (soft delete) · **Controller:** `SbpController` · **Service:** `SbpService` · **Form Request:** `BaseSbpRequest` → `StoreSbpRequest`, `UpdateSbpRequest` · **Export:** `SbpExport`.

### 5.1 Skema Penomoran Otomatis

Satu SBP menghasilkan **4 nomor dokumen sekaligus** dari satu nomor urut + tahun (`Sbp::buildNomorSet()`):
- `SBP-{n}/KBC.0102/{tahun}`
- `BA-{n}/RIKSA/KBC.010202/{tahun}` (Berita Acara Pemeriksaan)
- `BA-{n}/TEGAH/KBC.010202/{tahun}` (Berita Acara Penegahan)
- `BA-{n}/SEGEL/KBC.010202/{tahun}` (Berita Acara Penyegelan)

- Endpoint `sbp.get-last-number` mengembalikan nomor urut berikutnya (nomor tertinggi tahun berjalan + 1) untuk auto-fill di form.
- **Proteksi keunikan dua lapis:**
  1. Validasi aplikatif di `BaseSbpRequest::withValidator()` — cek nomor SBP terformat belum dipakai baris aktif (bukan soft-deleted).
  2. **Unique index di level database** pada kolom tersembunyi `nomor_sbp_active` (di-set otomatis lewat model event `saving`, bernilai `null` saat baris di-soft-delete) — mencegah race condition dua user submit nomor sama bersamaan.
- **Auto-retry saat race condition:** jika constraint DB tetap terlanggar (nomor direbut proses lain persis setelah validasi lolos), `SbpService::saveWithNomorRetry()` otomatis mencoba nomor+1 hingga 5 kali, lalu menampilkan notifikasi bahwa nomor otomatis disesuaikan. Jika tetap gagal, dilempar error validasi.
- Saat SBP dihapus (soft delete), `nomor_sbp_active` dikosongkan agar nomor tersebut bisa dipakai ulang oleh SBP baru — sementara `nomor_sbp` (kolom asli) tetap tersimpan untuk histori.

### 5.2 Data yang Dicatat per SBP

- Penomoran & tanggal (SBP, BA Riksa, BA Tegah, BA Segel, Surat Perintah — surat perintah bisa dipilih dari dropdown referensi, tanggal ikut terisi otomatis).
- **Identitas pelaku:** nama, jenis & nomor identitas, jenis kelamin, no HP, alamat di Indonesia.
- **Detail penindakan:** lokasi (dengan dropdown kota → kecamatan berantai, lihat §11.1), waktu, alasan penindakan, kota/kecamatan penindakan.
- **Barang bukti:** jenis barang, jumlah, satuan (relasi ke referensi), uraian, kondisi barang.
- **Petugas:** dua petugas (`id_petugas_1`, `id_petugas_2`, wajib berbeda — validasi `different`), nama disalin ke kolom `nama_petugas_1/2` saat simpan agar histori dokumen tidak berubah walau data petugas induk diedit kemudian.
- **Flag opsional:**
  - `flag_bast` — jika dicentang, otomatis membuat/mengelola record `Bast` terkait (lihat §5.4) dengan sub-form khusus.
  - `flag_ba_musnah` — jika dicentang, mengaktifkan input nomor BA Musnah dan tombol cetak dokumen pemusnahan.
  - **Saksi/Kuasa** (opsional, banyak per SBP) — switch `flag_saksi` membuka modal (`_saksi_modal.blade.php`) untuk menambah/mengubah/menghapus baris saksi; baris dikirim sebagai input tersembunyi `saksi[i][...]` (`_saksi_control.blade.php`). Field: `nama`, `jenis_identitas`, `nomor_identitas`, `jenis_kelamin`, `status` (wajib; `Saksi` atau `Kuasa`, lihat `Saksi::STATUS_OPTIONS`), serta `pekerjaan`, `tempat_lahir`, `tanggal_lahir` (opsional). Rule ada di `BaseSbpRequest::saksiRules()`. Jika switch dimatikan/modal dibatalkan, switch kembali mati. Pada **update**, saksi hanya disinkronkan bila form mengirim `sync_saksi=1` (`SbpService::syncSaksi()`): baris ber-`id` diperbarui, tanpa `id` dibuat baru, yang tidak lagi dikirim di-soft-delete — sehingga saksi tidak terhapus tanpa sengaja oleh request yang tidak membawa data saksi.

### 5.3 Relasi Data

- `Sbp` **hasOne** `Bast` (serah terima), **hasOne** `Lpt`, **hasMany** `Saksi`, **hasOne** `Lphp` (awal rangkaian penelitian, lihat §6), **belongsToMany** `Pencacahan` (lewat pivot `pencacahan_sbp`), **belongsTo** `Petugas` (×2, `withTrashed`).
- **Cascade konsisten via model event** (`Sbp::booted()`):
  - `deleting` (soft) → BAST dan Saksi ikut di-soft-delete; (force) → keduanya ikut di-force-delete.
  - `restoring` → BAST dan Saksi terkait ikut direstore.
  - Menjamin dokumen SBP, BAST, dan saksinya selalu konsisten status hapus/aktifnya tanpa perlu logic manual di controller.
  - Pola cascade serupa juga diterapkan berantai di seluruh rangkaian `Lphp → Lp → Lpp → Lpf → Split → Lhp` (§6).

### 5.4 CRUD & Alur

- **Create** (`sbp.create` / `input-sbp.blade.php`): form multi-bagian (partial: penomoran, identitas pelaku, detail penindakan, barang bukti, petugas, modal pelanggaran, modal BAST) dengan dropdown Surat Perintah yang mengisi otomatis nomor & tanggal.
- **Index** (`sbp.index` / `data-sbp.blade.php`): daftar dengan paginasi 10/hal, **pencarian** (nomor SBP, nama pelaku, jenis/nomor identitas, jenis barang) dan **filter rentang tanggal**.
- **Edit** (`sbp.edit`) — form sama dengan create, nomor urut diekstrak ulang dari `nomor_sbp` tersimpan via regex.
- **Delete** (`sbp.destroy`) — soft delete, cascading ke BAST dan Saksi.
- **Export Excel** (`sbp.export.excel`) — hormat filter pencarian & rentang tanggal yang sama dengan index; nama file otomatis memuat rentang tanggal.
- **API ringan** (`sbp.api.show`) — `GET /api/sbp/{id}` mengembalikan data SBP mentah dalam JSON (dipakai internal oleh form lain, misal Pencacahan, untuk mengambil detail SBP tanpa reload halaman).

### 5.5 Cetak Dokumen (PDF)

Semua di-render potret via DomPDF, kemudian di-`stream()` langsung ke browser (bukan diunduh paksa).

> **Catatan ukuran kertas (berlaku untuk *seluruh* dokumen cetak):** ukuran kertas diatur di satu tempat, `App\Helpers\CetakF4Pdf` (`PAPER_F4` = 215mm × 330mm = 609.45 × 935.43 pt, portrait). Semua controller cetak cukup memanggil `CetakF4Pdf::stream($view, $data, $filename)` (atau `::make()` bila hasilnya disimpan ke file). Template Blade di `resources/views/templatecetak/` **tidak boleh** menulis `@page { size: ... }` karena CSS itu menimpa `setPaper()` DomPDF — template hanya mengatur `margin`. Pengecualian: dua lampiran landscape BA Cacah (`330mm 215mm`) yang memang beda ukuran dan dirender langsung lewat `Pdf::loadView`. Diverifikasi dengan membandingkan `MediaBox` PDF sebelum/sesudah refactor.

| Route | Dokumen |
|---|---|
| `sbp.cetak.preview` | Pratinjau (iframe) sebelum cetak — validasi parameter `back` untuk cegah open-redirect (host harus sama dengan `config('app.url')`) |
| `sbp.pdf` | SBP — blok tanda tangan kiri memuat daftar saksi/kuasa (status + nama) bila ada |
| `sbp.pdf.ba-riksa` | Berita Acara Pemeriksaan |
| `sbp.pdf.ba-tegah` | Berita Acara Penegahan |
| `sbp.pdf.ba-segel` | Berita Acara Penyegelan |
| `sbp.pdf.bast` | Berita Acara Serah Terima (butuh `Bast` terkait; jika belum ada → redirect dengan error) |
| `sbp.pdf.semua` | Gabungan seluruh dokumen SBP dalam satu file — SBP dicetak **2 kali** (rangkap), dan BAST (jika ada) juga dicetak **2 kali**, masing-masing dipisah `page-break` |
| `sbp.berkas.index` / `sbp.berkas.cetak` | **Daftar berkas & cetak gabungan** (Checklist–LHP, `ChecklistSbpController`, lihat §5.6) |
| `sbp.pdf.label` | Label Barang ukuran kecil (12×8 cm) untuk ditempel di barang bukti fisik |
| `sbp.cetak.ba-musnah` | Berita Acara Pemusnahan (hanya jika `flag_ba_musnah` aktif & nomor terisi) |

### 5.6 Checklist Kelengkapan Berkas

**Controller terpisah:** `app/Http/Controllers/ChecklistSbpController.php` (di-extract dari `SbpController` agar tidak menggemukkan controller inti) · **Template:** `templatecetak/template-checklist-sbp.blade.php`.

- Daftar ~35 jenis dokumen standar proses penindakan-penyidikan (Surat Tugas Intelijen, LPPI, LKAI, NHI, dsb.).
- Status centang **otomatis** untuk item yang datanya sudah ada di sistem: Surat Perintah, BA Riksa/Tegah/Segel, SBP, LPT, BAST, BA Musnah — dan sejak refactor terbaru juga **LPHP, LP, LPP, LPF, SPLIT, LHP**, dicek lewat eager-load relasi berantai `lphp.lp.lpp.lpf.split.lhp` dari SBP. Item lain tetap dicentang manual di kertas.

**Halaman daftar berkas** (`sbp.berkas.index`, view `checklist-berkas-sbp.blade.php`): menu "Checklist Kelengkapan" di pratinjau SBP membuka halaman berisi daftar Checklist, LPHP, LP, LPP, LPF, SPLIT, LHP beserta nomor/tanggal. Dokumen yang belum dibuat tidak bisa dicentang. `sbp.berkas.cetak` (GET, `dokumen[]` opsional; kosong = semua yang sudah jadi) menggabungkan dokumen terpilih menjadi satu PDF lewat `app/Services/BerkasSbpService.php` (render tiap template terpisah lalu digabung dengan FPDI; dokumen belum jadi dilewati). Tes: `tests/Feature/ChecklistBerkasSbpTest.php`.

## 6. Modul: Rangkaian Penelitian Penyidikan (LPHP → LP → LPP → LPF → SPLIT → LHP)

Rangkaian dokumen penyidikan lanjutan pasca-SBP, **1:1 berantai** (`Sbp::lphp() → Lphp::lp() → Lp::lpp() → Lpp::lpf() → Lpf::split() → Split::lhp()`, semua `hasOne`/`belongsTo`, LHP adalah simpul terminal tanpa anak). Ditambahkan lewat rangkaian pull request `lphp_lp` dan `lpp_sd_lhp`.

Gambaran alur bisnis:
- **LPHP** — penelitian formal awal atas hasil penindakan pada SBP: menentukan dugaan pelanggaran (Cukai/Kepabeanan), pasal, dan data pelaku.
- **LP (Laporan Pelanggaran)** — dokumen penerimaan/pelimpahan perkara resmi berdasarkan LPHP, diterbitkan oleh pejabat.
- **LPP** — awal siklus "Penelitian Perkara" (grup permission terpisah dari LPHP/LP): mencatat asal perkara, jenis penindakan, dan uraian pelanggaran.
- **LPF** — menilai kelengkapan berkas, cukup/tidaknya barang & alat bukti, keberadaan pelaku, lalu menyusun kesimpulan & usulan (naik ke penyidikan atau tidak).
- **SPLIT (Surat Perintah Penelitian)** — surat tugas resmi untuk 2 petugas melakukan penelitian/penyidikan lanjutan.
- **LHP (Laporan Hasil Penelitian)** — dokumen akhir pipeline: modus pelanggaran, pemenuhan unsur pasal, kesimpulan, dan alternatif penyelesaian.

Permission terpisah per modul: `permission:lphp`, `permission:lp` (grup sidebar "Penelitian Penindakan"), dan `permission:lpp`, `permission:lpf`, `permission:split`, `permission:lhp` (grup sidebar "Penelitian Perkara").

### 6.1 Field per Modul

| Modul | Model / Controller | Field khas (di luar konseptor/pengampu/pemeriksa/nomor/tanggal umum) |
|---|---|---|
| LPHP | `Lphp` / `LphpController` | `dugaan_pelanggaran`, `uraian_kegiatan`, `uraian_brg_lphp_lp` (sumber utama uraian barang untuk seluruh dokumen turunan, lihat §6.4), `nama_tempat`, `pelaku_tidak_ditemukan` (flag boolean), `tanggal_lahir`, `kewarganegaraan`, `pasal`, `uu_terkait`, `catatan` |
| LP | `Lp` / `LpController` | Paling minim — hanya `pejabat_penerbit_id` (tidak ada konseptor/pengampu/pemeriksa, murni administratif) |
| LPP | `Lpp` / `LppController` | `asal_perkara`, `jenis_penindakan`, `status_pelanggaran`, `uraian_pelanggaran`, `dokumen_barang`, `catatan_atasan` |
| LPF | `Lpf` / `LpfController` | `status_penangkapan`, dokumen pendukung (surat limpahan, BAW saksi, BAP tersangka, resume perkara), `barang_hasil_penindakan`, `domain_perkara`, 6 poin kesimpulan boolean-seperti-dropdown (`lengkap_berkas`, `cukup_barang_bukti`, `cukup_alat_bukti`, `keberadaan_pelaku`, `keterkaitan_bukti_pelaku`, `indikasi_pelanggaran`), `kesimpulan` (disusun **otomatis** dari 6 poin di atas via `Lpf::composeKesimpulan()`), `usulan`, `catatan_disposisi` |
| SPLIT | `Split` / `SplitController` | `dasar`, `pertimbangan`, `petugas1_id` (Penanggung Jawab) dan `petugas2_id` (Pelaksana), wajib berbeda; di form Pelaksana di kiri dan Penanggung Jawab di kanan, sedangkan di cetakan Penanggung Jawab tetap lebih dulu, `uraian_tugas`, `penerbit_id` |
| LHP | `Lhp` / `LhpController` | `jenis_pelanggaran`, `pelaku_administrasi`, `saksi_saksi`, `uraian_barang_tambahan`, `sarana_pengangkut`, `dokumen_dokumen`, `modus_pelanggaran`, `pemenuhan_unsur_pasal`, `kesimpulan`, `alternatif_penyelesaian`, `informasi_lainnya`, `catatan_atasan` |

### 6.2 Alur Pembuatan Berantai

Pola konsisten di keenam controller:
- `index` menyediakan modal "Pilih [Dokumen Induk]" yang memuat partial via AJAX (`pickSbp` / `pickLphp` / `pickLp` / `pickLpp` / `pickLpf` / `pickSplit`) — masing-masing memuat daftar dokumen induk (paginasi) dengan anaknya di-eager-load untuk menandai baris yang **sudah** punya dokumen turunan.
- `create(?induk_id=X)` memvalidasi: induk wajib dipilih (redirect + error jika tidak), induk tidak boleh sudah punya anak aktif (redirect + error jika sudah). Form menampilkan data induk (read-only) + nilai default (tanggal, narasi) yang dihitung otomatis.
- `store()` — dibungkus `DB::transaction`, validasi `Rule::unique('<tabel>', '<induk>_id')->whereNull('deleted_at')` (cegah duplikasi anak aktif), hitung `nomor_xxx` via `formatNomorXxx()`, lalu `Model::create()`.
- Cascade soft-delete/restore antar level mengikuti pola yang sama seperti SBP↔BAST (§5.3) — menghapus dokumen induk (soft delete) ikut menghapus anaknya secara berantai, restore mengembalikannya.

### 6.3 Tanggal Default Otomatis

Nilai default (bisa diedit manual sebelum submit, bukan constraint DB):
- **LPHP & LP**: `tanggal_sbp + 6 hari` (`Lphp::defaultTanggalLphp()`, `Lp::defaultTanggalLp()`).
- **LPP**: *tidak ada* default otomatis — form dibiarkan kosong (celah kecil, lihat §13).
- **LPF**: `tanggal_lpp + 5 hari` (`Lpf::defaultTanggalLpf()`).
- **SPLIT**: sama dengan `tanggal_lpf` (`Split::defaultTanggalSplit()`).
- **LHP**: sama dengan `tanggal_lpf` (`Lhp::defaultTanggalLhp()` — bukan dari SPLIT meski relasinya anak SPLIT).

### 6.4 Penomoran Otomatis

Format sama untuk semua (`"{PREFIX}-{nomor_sbp_int}/KBC.010202/{tahun}"`), nomor urut mengikuti nomor SBP asal (dirambatkan lewat eager-load relasi berantai), tahun diambil dari tahun `tanggal_xxx` yang diinput (bisa berubah jika tanggal diedit lintas tahun):

| Modul | Method | Contoh format |
|---|---|---|
| LPHP | `Lphp::formatNomorLphp` | `LPHP-{n}/KBC.010202/{tahun}` |
| LP | `Lp::formatNomorLp` | `LP-{n}/KBC.010202/{tahun}` |
| LPP | `Lpp::formatNomorLpp` | `LPP-{n}/KBC.010202/{tahun}` |
| LPF | `Lpf::formatNomorLpf` | `LPF-{n}/KBC.010202/{tahun}` |
| SPLIT | `Split::formatNomorSplit` | `SPLIT-{n}/KBC.010202/{tahun}` |
| LHP | `Lhp::formatNomorLhp` | `LHP-{n}/KBC.010202/{tahun}` |

**Sumber kebenaran uraian barang:** form LPF dan template cetak LPP/LHP mengambil uraian barang dengan prioritas `optional($lphp)->uraian_brg_lphp_lp ?? optional($sbp)->uraian_barang` — field `uraian_barang` di SBP hanya jadi fallback; sumber utama adalah field khusus di LPHP (yang mungkin sudah dikoreksi saat LPHP dibuat).

### 6.5 Cetak PDF

Semua enam modul punya preview PDF satuan (route `xxx.preview`, `Route::resource(...)->except(['show'])` — preview berfungsi sebagai pengganti `show`).

**Cetak gabungan khusus LHP** (`lhp.preview-berkas` → `LhpController::previewBerkas`): mencetak **bundel Berkas Penyidikan** (LPP+LPF+SPLIT+LHP saja, tanpa LPHP/LP) dalam satu file `Berkas-Penyidikan-{nomor_lp}.pdf`. Implementasinya merender 4 PDF terpisah ke `storage/app/temp`, menggabungkan halaman-halamannya dengan **FPDI** (bukan satu template HTML gabungan — pendekatan lama yang dibuang karena tabrakan class CSS antar-template seperti `.kop`/`.judul`/`.ttd` yang dipakai ulang dengan nilai berbeda tiap dokumen), lalu file sementara dihapus.

### 6.6 Default Penandatangan (Referensi Penandatangan)

**Model:** `RefPenandatangan` (tabel `ref_penandatangan`, `LogsActivity`) · **Controller:** `RefPenandatanganController` · **View:** `ref-penandatangan.blade.php`

- Menyimpan satu petugas default per pasangan `dokumen` + `peran` (unik). Daftar dokumen dan peran (16 isian) ada di `RefPenandatangan::DOKUMEN`; nama peran + `_id` sama dengan nama field di form dokumen.
- `RefPenandatangan::defaultUntuk($dokumen)` dipanggil `create()` di keenam controller dan **hanya mengisi nilai awal form create**. Pilihan tetap bisa diganti, input lama (`old()`) lebih diutamakan, form edit dan dokumen tersimpan tidak terpengaruh.
- Semua peran, termasuk **Konseptor**, selalu memakai pilihan di referensi; akun yang login tidak berpengaruh.
- Petugas yang di-soft-delete diabaikan; halaman pengaturan menampilkan peringatan dan garis tepi kuning pada isiannya.
- **Simpan** (`PUT /ref-penandatangan`): satu formulir untuk semua isian, boleh dikosongkan. Peran yang tidak dikirim tidak diubah, dan hanya perubahan nyata yang masuk Activity Log.
- **Tampilan:** kartu dua kolom, dikelompokkan seperti sidebar (Penelitian Penindakan, Penelitian Perkara), lencana "n/m terisi" per dokumen, tombol Simpan menempel di bawah layar. Urutan isian: Konseptor kiri, Pemeriksa kanan, Pengampu/Kepala Seksi satu baris penuh; SPLIT: Pelaksana kiri, Penanggung Jawab kanan. Pengelompokan dan ikon ada di view (`$grupList`), jadi dokumen baru di `RefPenandatangan::DOKUMEN` harus ditambahkan juga di sana.
- Petugas 1 dan 2 SPLIT wajib berbeda, baik di halaman ini maupun di `SplitController` (store/update).
- Batasan: tidak ada masa berlaku dan tidak ada Plh./Plt.; judul jabatan di template cetak masih tertulis tetap.
- Tes: `tests/Feature/RefPenandatanganTest.php`, `tests/Browser/RefPenandatanganTest.php`.

## 7. Modul: Pemeriksaan Badan

**Model:** `PemeriksaanBadan` · **Controller:** `PemeriksaanBadanController`

Dokumentasi pemeriksaan fisik terhadap seseorang (mis. penumpang) — terpisah dari SBP karena tidak selalu berujung penindakan barang.

- Data: nomor & tanggal BA Riksa, referensi surat perintah, identitas lengkap orang yang diperiksa (nama, jenis/no identitas, tempat & tanggal lahir, jenis kelamin, **kewarganegaraan** — dropdown daftar negara lengkap hardcode di controller, alamat identitas & tempat tinggal, asal & tujuan perjalanan), lokasi & jenis pemeriksaan, hasil pemeriksaan, rekan perjalanan, data sarana angkut (nama sarkut, no register), dokumen barang terkait (jenis, nomor, tanggal), dua petugas pemeriksa (**wajib berbeda** — validasi `different:id_petugas_1`, disamakan dengan SBP & Pencacahan).
- **Penomoran otomatis:** endpoint `pemeriksaan-badan.get-last-number` menghitung nomor urut berikutnya dari pola `BA-{n}` tahun berjalan (regex, bukan kolom integer terpisah seperti SBP).
- **Soft delete** — model kini pakai `SoftDeletes` (sebelumnya hapus permanen); data terhapus tetap tersimpan di database dan bisa dipulihkan.
- CRUD lengkap kecuali `show` (tidak ada halaman detail terpisah — cukup index/edit).
- **Cetak PDF** (`pemeriksaan-badan.cetak`): ukuran kertas sama dengan modul lain (~215mm × 330mm lewat CSS `@page`, lihat catatan di §5.5), memuat representasi tanggal dalam kalimat terbilang Bahasa Indonesia (`TerbilangHelper`, lokal Carbon `id`).

## 8. Modul: LPT (Laporan Pelaksanaan Tugas)

**Model:** `Lpt` (soft delete, `InteractsWithMedia`) · **Controller:** `LptController`

- Setiap LPT **terikat 1:1 ke sebuah SBP** (`sbp_id`, relasi `belongsTo`); tabel SBP dipilih lewat modal AJAX (partial `sbp-table.blade.php`) yang bisa dipanggil ulang saat create maupun edit.
- Jenis LPT saat ini hanya satu opsi aktif: **`bandara`** (LPT Penindakan Bandara) — struktur kode (`getJenisLptOptions()`) sudah disiapkan untuk menambah jenis LPT lain di masa depan.
- **Penomoran:** `nomor_lpt_int` diinput manual, diformat otomatis jadi `LPT-{n}/KBC.0102/{tahun}` (tahun diambil dari `tanggal_lpt`). Unique per tahun aktif (mengabaikan baris yang sudah soft-deleted).
- **Proteksi keunikan nomor di level database** (pola identik dengan `nomor_sbp_active` di SBP, §5.1): kolom tersembunyi `nomor_lpt_int_active` disinkronkan otomatis lewat model event `saving` (`null` jika baris soft-deleted), dilindungi unique index.
- **Upload foto (multi-file, Spatie MediaLibrary, collection `photos`):**
  - Validasi: image (`jpeg,png,jpg,gif`), maks 10 MB/file. **SVG tidak diterima** (mencegah risiko XSS lewat SVG yang bisa memuat script).
  - Otomatis dikompresi (`PhotoUploadService::compressInPlace`) jika ukuran > 300 KB, sebelum masuk MediaLibrary.
  - Nama file di-random (40 karakter) — mencegah tabrakan nama & mengaburkan nama asli file.
  - Saat edit, foto lama bisa dihapus satuan lewat `deleted_photos[]` (ID media), foto baru ditambahkan tanpa menghapus yang lama (append, bukan replace).
- **Akses foto privat:** route `lpt.showPhoto` men-stream isi file dari disk `local` (bukan URL publik langsung) berdasarkan ID record `Media`, dengan header `Content-Type` sesuai mime asli.
- **Preview/cetak PDF** (`lpt.preview`) — ukuran kertas ~215mm × 330mm lewat CSS `@page` (lihat catatan di §5.5), memuat data SBP & BAST terkait.
- **Laporan WhatsApp** (`lpt.laporan-wa`) — meng-generate **teks polos** (bukan PDF) dari template Blade (`template-laporan-wa/template-penindakan-bandara.blade.php`), dirender sebagai `text/plain`, dimaksudkan untuk disalin-tempel langsung ke pesan WhatsApp pelaporan cepat ke atasan/rekan kerja.

## 9. Modul: Pencacahan (Berita Acara Pencacahan Barang)

Modul paling kompleks di aplikasi ini — **inventarisasi rinci per-item** dari barang bukti yang tercantum di satu atau lebih SBP.

**Model:** `Pencacahan`, `PencacahanSbp` (pivot kustom + `InteractsWithMedia`), `DetailPencacahan` · **Controller:** `PencacahanController` (kini tipis; logika dipindah ke service) · **Service:** `PencacahanService` (store/update/destroy), `PencacahanCetakService` (PDF BA Cacah), `PhotoUploadService`.

### 9.1 Struktur Data (3 Level)

```
Pencacahan (1 dokumen BA Cacah)
 └─ PencacahanSbp (pivot: 1 SBP yang ikut dicacah dalam BA ini, + 1 foto/singleFile via MediaLibrary)
     └─ DetailPencacahan (banyak baris: setiap baris = 1 item/jenis barang spesifik)
```

- `Pencacahan` memakai **custom pivot model** `PencacahanSbp` (bukan pivot default Laravel) agar pivot bisa punya ID sendiri, relasi `details()`, dan koleksi media sendiri (`registerMediaCollections()` → collection `foto`, `singleFile()`, disk `local`).
- `Pencacahan::details()` adalah **hasManyThrough** 2 lapis melalui pivot — memudahkan ambil semua detail barang milik satu dokumen BA Cacah lintas semua SBP-nya sekaligus.
- **Klasifikasi otomatis Cukai vs Pabean:** `DetailPencacahan::kategoriLampiran()` menentukan kategori lampiran cetak berdasarkan nama jenis barang (daftar tetap: Hasil Tembakau, Etil Alkohol, Minuman Mengandung Etil Alkohol, Pita Cukai = Cukai; selain itu = Pabean). Dipakai untuk memisah lampiran cetak (§9.5) dan agar SBP yang tidak relevan tidak ikut tercetak kosong di kategori tersebut (`Pencacahan::sbpUntukKategori()`).

### 9.2 Form Barang Dinamis (Conditional Fields)

`DetailPencacahan` punya ~35 kolom opsional yang menampung atribut berbeda-beda tergantung jenis barang — field yang relevan disaring lewat `array_intersect_key` terhadap `$fillable` saat simpan (kolom yang tidak dipakai jenis barang tsb otomatis diabaikan, bukan error).

- Endpoint AJAX `pencacahan.getBarangFields` (`POST`) menerima `id_jenis_barang`, mengembalikan **fragmen HTML form** (bukan JSON) sesuai jenis barang:
  - **View kondisional** (`_conditional.blade.php`) untuk 27 jenis barang berdaftar (Hasil Tembakau, HP/Gadget, Elektronik, Kendaraan Darat/Air/Udara, MMEA, Etil Alkohol, Pita Cukai, Narkotika, Senjata Api, Uang Tunai, CITES, Logam Mulia, Crude Oil, CPO & turunannya, Bahan Kimia, Radioaktif, Hewan/Tumbuhan non-CITES, Cagar Budaya, Kayu & Rotan, Produk HAKI, Alat Kesehatan, Kosmetik, Obat-obatan, Kayu Olahan) — tiap jenis menampilkan kolom spesifik (mis. IMEI untuk HP, kadar alkohol untuk MMEA, no BPOM untuk obat, dsb.).
  - Daftar jenis barang yang memakai view kondisional kini berada di model: `DetailPencacahan::JENIS_BARANG_CUKAI` + `DetailPencacahan::JENIS_BARANG_KONDISIONAL_LAIN`, digabung dengan `array_merge` di `getBarangFields()` (bukan lagi array lokal di controller).
  - **Cache sisi klien:** form Create/Edit menyimpan HTML field per jenis barang di `conditionalFieldsCache` (Map JS) — dipakai **hanya untuk baris baru (data kosong)**; baris dengan data tersimpan selalu fetch fresh. Mengurangi request berulang saat banyak baris berjenis sama.
  - **View default** (`_default.blade.php`) untuk jenis barang di luar daftar tersebut — field generik (jumlah, satuan, uraian).
- **Satuan default otomatis:** setiap `RefJenisBarang` punya `id_satuan_default` (relasi ke `RefSatuan`); saat jenis barang dipilih di form, dropdown Satuan ikut terisi otomatis (bisa diubah manual oleh user) — nilai default dikelola lewat halaman Referensi Jenis Barang.
- **Representasi kuantitas tampilan** (`DetailPencacahan::jumlahTampil`, accessor): karena kolom "jumlah" berbeda per jenis barang, accessor ini memilih otomatis field mana yang relevan untuk ditampilkan (`jumlah`+satuan → `total_batang` → `jumlah_botol` → `jumlah_kemasan` → `berat` gram → `volume` → fallback `"1"` untuk barang yang form-nya tak punya kolom kuantitas, mis. HP/Elektronik/Kendaraan/Senjata Api/Kosmetik — dianggap 1 baris = 1 unit).

### 9.3 Pemilihan SBP (Modal Pencarian Dinamis)

Endpoint `pencacahan.searchSbp` melayani dua mode dari satu fungsi:
- **Mode Create** (tanpa `pencacahan_id`): semua SBP yang **sudah pernah dicacah** (di BA Cacah manapun) ditandai `is_disabled` — mencegah satu SBP masuk ke dua dokumen pencacahan berbeda.
- **Mode Edit** (dengan `pencacahan_id`): hanya SBP yang dicacah oleh dokumen **lain** yang ditandai disabled; SBP yang sudah terikat ke dokumen yang sedang diedit tetap bisa dipilih/dihapus bebas.
- Mendukung pencarian teks (nomor SBP/nama pelaku) + paginasi, response AJAX (JSON + HTML pagination) atau JSON biasa.

### 9.4 Alur Simpan (Create/Update)

- Logika simpan ada di `PencacahanService::store()/update()/destroy()`, masing-masing dibungkus `DB::transaction` agar konsisten; controller hanya memvalidasi dan memanggil service.
- `Pencacahan::sbp()->sync($id_sbp)` menautkan SBP terpilih ke dokumen.
- Untuk tiap SBP: detail barang (dikirim sebagai JSON per-SBP dari frontend, `detail_barang_json[sbp_id]`) di-decode lalu disimpan sebagai banyak baris `DetailPencacahan` (saat update: baris lama dihapus dulu, lalu insert ulang — bukan diff/patch).
- **Upload foto per SBP** (bukan per dokumen) — 1 foto per pasangan Pencacahan-SBP (`singleFile()`), dikompresi otomatis sama seperti LPT (>300 KB → resize+kompres bertahap), nama file random.
- **Update foto** punya 3 skenario eksplisit: (1) ada upload baru → otomatis mengganti foto lama (`singleFile`), (2) tidak ada upload baru tapi user tandai `remove_foto[sbp_id]=1` → foto lama dihapus tanpa pengganti, (3) tidak ada aksi → foto lama tetap.
- Validasi mencakup keunikan `no_ba_cacah`, minimal 1 SBP dipilih, petugas 1 & 2 wajib berbeda (jika keduanya diisi), foto opsional (image, maks 5 MB).
- **Delete**: pivot `pencacahan_sbp` dihapus eksplisit sebelum dokumen induk dihapus.

### 9.5 Cetak PDF (Multi-Dokumen Digabung via FPDI)

Proses cetak (`pencacahan.cetak`, logikanya di `PencacahanCetakService::generate()` yang mengembalikan binary PDF; controller hanya mengirim response `inline`) paling rumit di aplikasi — menggabungkan **beberapa PDF terpisah menjadi satu file** karena tiap bagian punya orientasi/layout berbeda:

1. Render **halaman potret utama** (`template-ba-cacah`) → disimpan sementara ke `storage/app/temp`.
2. Render **lampiran per kategori** (`template-ba-cacah-lampiran-cukai`, `template-ba-cacah-lampiran-pabean`) — **hanya jika kategori tsb punya detail barang** (kategori kosong dilewati, tidak ikut tercetak sama sekali); tiap lampiran dapat data SBP & detail yang sudah difilter khusus kategorinya.
3. **FPDI** menggabungkan: halaman 1 dari dokumen potret → seluruh halaman lampiran Cukai → seluruh halaman lampiran Pabean → sisa halaman dokumen potret (jika halaman 1 dokumen potret sebenarnya multi-halaman, halaman 2+ disisipkan di akhir).
4. Output di-stream langsung sebagai response PDF (`inline`), file sementara dihapus setelah selesai (di blok `try`) maupun saat exception (blok `catch` tetap membersihkan file sebelum melempar ulang error).

### 9.6 Halaman Terkait

- **Index** (`pencacahan.index`) — daftar dokumen BA Cacah, dengan relasi petugas & SBP ter-eager-load.
- **Show** (`pencacahan.show`) — detail lengkap satu dokumen (petugas, semua SBP + pivot ID, semua detail barang dengan jenis & satuan).
- **Create/Edit** — form kompleks dengan modal pemilihan SBP + area detail dinamis per SBP terpilih.
- **Anti N+1 foto:** `Pencacahan::loadMediaPivotSbp()` meng-eager-load media seluruh pivot SBP dengan satu query; dipanggil di `show()` dan `cetak()` supaya `getMedia('foto')` di view tidak query per SBP.
- **Akses foto**: route `pencacahan.showPhoto`, mekanisme sama seperti LPT (stream dari disk privat berdasar ID `Media`).

## 10. Modul Referensi (Master Data)

Seluruhnya CRUD sederhana berbasis modal (tanpa halaman create/edit terpisah — index + modal add/edit di halaman sama), sebagian besar tanpa `Route::resource` khusus, memakai kombinasi GET/POST/PUT/DELETE manual.

| Modul | Model | Keterangan |
|---|---|---|
| **Data Petugas** | `Petugas` (soft delete) | Nama, NIP (unik di antara baris aktif, auto-format tampilan NIP 18 digit jadi `xxxxxxxx xxxxxx x xxx`), pangkat & golongan (diambil otomatis dari `PangkatGolongan` terpilih saat submit — bukan diketik manual), jabatan. |
| **Pangkat/Golongan** | `PangkatGolongan` | Daftar pasangan pangkat–golongan untuk dropdown di form Petugas. **Controller kosong (stub)** — tidak ada UI/route aktif untuk CRUD-nya sendiri; data tampaknya dikelola lewat seeder/DB langsung. |
| **Referensi Pelanggaran** | `RefPelanggaran` | Daftar jenis pelanggaran (dipakai di modal pelanggaran pada form SBP). |
| **Referensi Satuan** | `RefSatuan` | Daftar satuan barang (kg, botol, unit, dst.) — dipakai luas di SBP & Pencacahan. |
| **Referensi Jenis Barang** | `RefJenisBarang` | Daftar jenis barang beserta **satuan default**-nya (`id_satuan_default` → `RefSatuan`) — mempercepat input Pencacahan. Urutan tampil dikontrol kolom `nomor_urut`. |
| **Referensi Surat Perintah** | `SuratPerintah` (soft delete) | Nomor & tanggal Surat Perintah (Route::resource, `create/edit/show` dinonaktifkan — hanya index+modal). Dipakai sebagai sumber dropdown di form SBP & Pemeriksaan Badan. |
| **Referensi Penandatangan** | `RefPenandatangan` | Petugas default per peran untuk LPHP s.d. LHP, satu halaman formulir (bukan modal, tidak memakai `Cacheable`). Lihat §6.6. |
| **Referensi Kota/Kecamatan** | `RefKota` | Kota/kabupaten wilayah kerja beserta daftar kecamatannya (kolom JSON `kecamatan`, diisi satu per baris di modal). Sumber dropdown lokasi penindakan form SBP (§11.1). Permission `ref-lokasi`. |
| **Referensi Tarif Cukai** | `RefTarifCukai` (soft delete) | Golongan/jenis, rentang HJE (Harga Jual Eceran) min-max, dan tarif cukai — dipakai pada form barang kena cukai di Pencacahan. |

Semua model referensi di atas (kecuali `Petugas`, `SuratPerintah`, dan `RefPenandatangan`) memakai trait `Cacheable` (§11.7) — perubahan lewat modal add/edit otomatis membersihkan cache-nya.

Catatan: `BastController` juga masih **stub kosong** — `Bast` tidak punya UI CRUD mandiri; seluruh siklus hidupnya (create/update/delete) dikelola **implisit** lewat form SBP (`flag_bast`) via `SbpService`, bukan lewat `Route::resource('bast', ...)` yang terdaftar tapi tidak dipakai.

## 11. Fitur Pendukung / Cross-Cutting

### 11.1 Lokasi Berjenjang (Kota → Kecamatan)
Daftar kota di form SBP dan endpoint AJAX `LokasiController::getKecamatan` dibaca dari tabel `ref_kota` (Referensi Kota/Kecamatan, §10). Isi awal = daftar lama (Banda Aceh, Aceh Besar, Pidie, Pidie Jaya). Edit SBP tetap menampilkan kota/kecamatan tersimpan yang sudah tidak ada di referensi agar tidak hilang saat disimpan ulang.

### 11.2 Terbilang (Angka & Tanggal ke Kata)
`TerbilangHelper` (autoload via `composer.json` `files`) — mengonversi angka ke kata Bahasa Indonesia secara rekursif (mendukung hingga jutaan) dan memformat tanggal lengkap dalam kalimat (mis. "Senin, tanggal Lima belas bulan Januari tahun Dua ribu dua puluh enam"). Dipakai di dokumen cetak SBP dan Pemeriksaan Badan agar sesuai kaidah penulisan berita acara resmi.

### 11.3 Kompresi & Penyimpanan Foto
`PhotoUploadService` — layanan sentral untuk seluruh upload gambar aplikasi (LPT & Pencacahan): kompresi bertahap (resize progresif 1200px→800px, kualitas JPEG turun 70%→65%) hanya dijalankan jika ukuran asli melebihi threshold (default 300 KB), berhenti begitu ukuran sudah di bawah ambang. Mendukung mode `store()` (simpan langsung ke disk Laravel) maupun `compressInPlace()` (kompres file upload sementara di tempat, sebelum diserahkan ke Spatie MediaLibrary yang mengelola disk-nya sendiri).

**Komponen JS upload foto** (`PhotoUploadField`) kini berada di `resources/js/photo-upload.js` (dipindah dari `public/js/`) dan disisipkan **inline** ke halaman lewat partial `partials/photo-upload-script.blade.php` (`file_get_contents(resource_path(...))`), bukan `<script src>` — di hosting yang folder web-nya terpisah dari aplikasi, file di `public/` tidak ikut ter-deploy sehingga 404 dan foto tidak tampil/terunggah. Dipakai form LPT dan Pencacahan.

### 11.4 Console Commands
`p2:install` — instalasi/pembaruan per kantor (§3.4). Tiga command migrasi satu-kali (foto lama → Spatie MediaLibrary) sudah dihapus beserta tabel `lpt_photos` dan `pencacahan_photos` (migration `drop_legacy_photo_tables`).

### 11.5 Database Explorer
`DatabaseController` (`/database`) — memuat daftar seluruh tabel di database aktif (`Schema::getTables()`) dan menampilkan isi tabel manapun secara paginasi (15 baris/hal) langsung dari sistem, tanpa perlu tool eksternal. Berguna untuk debugging cepat, namun **tidak ada pembatasan tabel yang boleh dilihat** (termasuk tabel sistem seperti `jobs`, `cache`, `sessions`) — akses dibatasi untuk admin saja, lihat catatan keamanan di §13.

### 11.6 Zona Waktu
`config('app.timezone')` dibaca dari env `APP_TIMEZONE` (bawaan `Asia/Jakarta`; kantor WITA isi `Asia/Makassar`, WIT isi `Asia/Jayapura`) — sebelumnya `UTC`. Ini memengaruhi seluruh `now()`/`Carbon::now()` di aplikasi, termasuk timestamp yang disimpan di kolom `created_at`/`updated_at` (termasuk `activity_logs`). **Catatan penting:** perubahan ini hanya berlaku untuk data baru — timestamp yang sudah tersimpan sebelum perubahan ini (dalam UTC) tidak ikut terkonversi, sehingga saat ditampilkan akan tampak mundur 7 jam dari waktu sebenarnya.

### 11.7 Cache
Driver: `database` (tabel `cache`, `CACHE_STORE=database`). Dua mekanisme berbeda:
- **`app/Traits/Cacheable.php`** — dipakai model referensi (`RefSatuan`, `RefJenisBarang`, `RefTarifCukai`, `RefPelanggaran`, `PangkatGolongan`, `RefKota`). Meng-cache seluruh baris tabel (`Cache::rememberForever`, key `ref-cache:<table>`), otomatis dibersihkan lewat event Eloquent `saved`/`deleted`.
- **`Role::cachedSummary($roleId)`** — meng-cache ringkasan `is_admin` + daftar key permission per role (key `role-cache:<id>`), dipakai `User::hasPermission()`/`isAdmin()` agar tidak query berulang tiap request. Dibersihkan otomatis lewat event `saved`/`deleted` pada `Role`. **Perhatian:** `sync()` pada relasi `Role::permissions()` (dipakai `RoleController` dan `RoleSeeder`) **tidak** memicu event Eloquent `saved` — kedua tempat itu memanggil `Role::forgetCache()` secara manual setelah `sync()` untuk menghindari cache basi.

Halaman `system-cache` (`SystemCacheController`, khusus admin) menampilkan driver cache aktif + jumlah baris tercache per model referensi, dengan tombol "Bersihkan Cache" (`Artisan::call('cache:clear')` — membersihkan **seluruh** cache, bukan selektif).

### 11.8 Validasi Form & Notifikasi Error

Seluruh halaman create/edit yang punya input (Pemeriksaan Badan, SBP + modal BAST/BA Musnah, Pencacahan, LPHP, LP, LPP, LPF, SPLIT, LHP, Profil) mengikuti pola validasi yang sama:

- **Notifikasi per-field** — tiap input yang gagal validasi diberi border merah (`is-invalid`) + pesan spesifik di bawahnya (`invalid-feedback`), bukan cuma daftar error umum di atas form. Field dinamis yang tidak punya `@error` langsung pun sudah dilengkapi (mis. field "Dokumen Barang" di Pemeriksaan Badan, seluruh partial form SBP yang sebelumnya nol penanda error).
- **Pesan Bahasa Indonesia manusiawi** — pesan default Laravel (Inggris) diganti lewat `messages()`/`attributes()` kustom di tiap controller (`validationMessages()`/`validationAttributes()`, pola konsisten di `PemeriksaanBadanController`, `PencacahanController`, `LhpController`, `LpfController`, `LphpController`, `LppController`, `LptController`, `LpController`, `SplitController`, `ProfileController`) atau lewat `messages()`/`attributes()` bawaan `FormRequest` (`BaseSbpRequest`).
- **Atribut `required` HTML diselaraskan dengan rule server** — setiap field yang `required` di validasi server kini juga punya `required` di HTML, sehingga browser mencegah submit sebelum lengkap (lapis pertama, sebelum validasi server yang tetap jadi penjamin akhir dan tidak bisa dilewati).
- **Field yang tak terwakili `required` HTML biasa** (dikelola lewat modal/JS, bukan input form langsung) diberi pemblokiran JS tersendiri:
  - Sub-form **BAST** di form SBP — tombol "Simpan Data BAST" memvalidasi 6 field wajibnya (`checkValidity()`/`reportValidity()`) sebelum modal boleh ditutup.
  - Pemilihan dokumen **SBP** di form Pencacahan (`id_sbp`, via modal+tabel) dan form **LPT** (`sbp_id`, via modal) — listener `submit` pada form membatalkan pengiriman + menyorot kontrol terkait jika belum ada SBP terpilih.
- **Notifikasi ringkasan error tunggal** — blok `$errors->any()` hanya dirender sekali, di level layout (`layouts/app.blade.php`, muncul tepat di atas card konten). Duplikat yang sebelumnya ada di dalam card (Pemeriksaan Badan, SBP edit, Pencacahan) sudah dihapus.

### 11.9 Pengujian & CI

- **Suite** (`phpunit.xml`): `Unit` (`tests/Unit`) untuk logika murni tanpa framework/DB — saat ini `TerbilangHelperTest` (angka→kata, `ucfirst`, tanggal terbilang); `Feature` (`tests/Feature`) untuk alur HTTP per modul (render index/create/edit + store/update happy-path & validasi): Admin Management, LPT, Pemeriksaan Badan, Pencacahan, rangkaian penyidikan (`PenyidikanChainTest`), Profil, Referensi CRUD, Referensi Penandatangan (`RefPenandatanganTest`), Referensi Kota/Kecamatan (`RefKotaTest`), Profil Kantor (`ProfilKantorTest`), password awal (`PasswordAwalTest`), perintah `p2:install` (`P2InstallTest`), SBP (render + race condition nomor), serta `HalamanUtamaTest` (dashboard & redirect tamu). `SbpViewRenderTest` memastikan seluruh view create/edit SBP (termasuk partial saksi) ter-render. Database tes: SQLite `:memory:`.
- **Tes browser (Laravel Dusk)** — `tests/Browser/`, dijalankan `php artisan dusk` dengan konfigurasi terpisah `phpunit.dusk.xml` (bukan bagian `composer test`/CI). `Tests\DuskTestCase` menyalakan ChromeDriver + server PHP bawaan di `127.0.0.1:8100` dengan database file khusus `database/dusk.sqlite` (env diteruskan eksplisit agar tidak pernah menyentuh database development; gagal bila port 8100 sudah terpakai). Helper: `Tests\Concerns\MembuatRantaiPenyidikan` & `MengisiFormBrowser`, page object `tests/Browser/Pages/`. Cakupan per modul: Input SBP (`InputSbpTest` — tanpa BAST/BA Musnah/saksi, banyak saksi, batal modal saksi, validasi field wajib modal, edit menampilkan saksi tersimpan), Pemeriksaan Badan, LPT (input/edit, dengan & tanpa foto, hapus/ganti foto), Pencacahan (input/edit, foto tampil/ganti/hapus, 30 jenis barang berbeda memuat field dan memakai cache, edit 30 barang tersimpan fetch fresh lalu baris baru memakai cache), Checklist Berkas SBP (`ChecklistBerkasSbpTest`, juga ada versi Feature), rangkaian penyidikan LPHP→LHP (`PenyidikanChainTest`, input+edit tiap modul), halaman daftar berkas SBP (`ChecklistBerkasSbpTest` — buka dari menu, Pilih Semua, centang per baris), dan Referensi Penandatangan (`RefPenandatanganTest` — simpan default lalu form LPHP terisi). Folder `screenshots`, `console`, `source` di-gitignore.
- **Basis tes bersama** — `Tests\TestCase` sudah memakai `RefreshDatabase` dan trait `Tests\Concerns\MenyiapkanDataUji` (`tests/Concerns/`) berisi helper `loginSebagaiAdmin()`, `buatPetugas()`, `buatDuaPetugas()`, `buatSbp($nomorInt, $namaPelaku)`. Feature test baru cukup memanggil helper ini di `setUp()`, tidak perlu menyalin data dasar lagi. Tes unit memakai `PHPUnit\Framework\TestCase` biasa (tanpa boot aplikasi), sehingga locale Carbon tidak ter-set — jangan mengasersi nama bulan di sana.
- **CI** (`.github/workflows/tests.yml`, PHP 8.3): berjalan pada `push` ke `main` dan semua `pull_request`; run lama pada ref yang sama dibatalkan (`concurrency`), permission `contents: read`. Dua job: **`lint`** (`vendor/bin/pint --test tests` — hanya folder `tests/`, karena `app/`, `routes/`, `config/` belum bersih menurut Pint) dan **`test`** (composer install dengan cache direktori download, `npm ci` + `npm run build` karena view memakai `@vite` dan butuh manifest, lalu `php artisan test --testsuite=Unit` disusul `--testsuite=Feature`). Lokal: `composer test`.


### 11.10 Profil Kantor (identitas kantor pemakai)
Tabel satu baris `profil_kantor` (model `ProfilKantor`, helper global `kantor()`), dikelola admin di **System → Profil Kantor**: nama aplikasi, nama kanwil, nama kantor (lengkap/sedang/singkat), alamat & kontak untuk kop surat, kota tempat tanda tangan, kode nomor kantor (mis. `KBC.0102`, dipakai nomor SBP & LPT) dan kode nomor seksi (mis. `KBC.010202`, dipakai BA, LPHP, LP, LPP, LPF, SPLIT, LHP, BAST, dll.), jabatan kepala seksi, lokasi tugas, dan logo kop (unggahan disimpan privat, disajikan lewat route `profil-kantor.logo`). Semua kop surat PDF, judul halaman, laporan WhatsApp dan nomor dokumen membaca nilai ini (`kantor()->nomor(...)`, `kantor()->kopKanwil()`, dst.). Nilai disimpan di cache selamanya dan dibersihkan otomatis saat disimpan. Nilai awal migration = identitas KPPBC TMP C Banda Aceh, sehingga instalasi lama tidak berubah. Nomor dokumen yang sudah tersimpan tidak ikut berubah bila kode diganti.

## 12. Skema Database (Migrasi Kunci)

Tabel inti beserta evolusi skemanya (urut kronologis migrasi):

- `pangkat_golongan`, `petugas` (+ soft delete & NIP unik belakangan)
- `sbp` (+ flag BA musnah, soft delete, field identitas pelaku tambahan, **unique index `nomor_sbp_active`**)
- `bast` (dokumen jadi nullable belakangan, + soft delete)
- `saksi` (FK `sbp_id` cascade, identitas + `status` Saksi/Kuasa, soft delete) — migrasi `2026_10_06_100000`
- `ref_pelanggaran`, `ref_satuan`
- `lpt` (+ `sbp_id`, soft delete, `nomor_lpt_int`, **`nomor_lpt_int_active` + unique index**)
- `surat_perintah`
- `pemeriksaan_badan` (+ field surat perintah belakangan)
- `pencacahan`, `pencacahan_sbp` (pivot)
- `ref_jenis_barang` (+ `id_satuan_default` belakangan), `ref_tarif_cukai`
- `detail_pencacahan` (+ `kondisi_barang`, `negara_asal` ditambah belakangan)
- `media` (tabel Spatie MediaLibrary); tabel foto lama `lpt_photos` & `pencacahan_photos` di-drop (`2026_10_07_100000_drop_legacy_photo_tables`)
- `lphp`, `lp` (+ field identitas pelaku, `uraian_kegiatan`, `uraian_brg_lphp_lp`, `pelaku_tidak_ditemukan` ditambah belakangan ke `lphp`; rename kolom `pabean`→`kepabeanan`)
- `lpp`, `lpf`, `split`, `lhp` (dibuat serentak; `lpf` mendapat kolom kesimpulan tambahan + restrukturisasi field kelengkapan dokumen belakangan)
- `ref_penandatangan` (unik `dokumen` + `peran`, FK `petugas_id` nullable) — migrasi `2026_11_25_100000`, sekaligus membuat permission `ref-penandatangan`
- `users` (+ `nip`, `petugas_id`, kolom `role` string → dimigrasikan ke `role_id`)
- `activity_logs`
- `roles`, `permissions`, `permission_role` (pivot)

## 13. Observasi & Potensi Perbaikan (Bukan Bug — Catatan Arsitektur)

Bagian ini murni observasi berdasarkan pembacaan kode, bukan pekerjaan yang sedang berjalan:

1. **`PangkatGolonganController` adalah stub kosong** — tidak ada UI/route CRUD aktif; data pangkat/golongan tampaknya dikelola lewat seeder/DB langsung. **`BastController` juga stub** — siklus hidup `Bast` sepenuhnya dikelola lewat `SbpService`, meski route resource-nya terdaftar. Aman dibiarkan atau dibersihkan tergantung rencana ke depan. Rute `bariksa-badan` (sisa sebelum `PemeriksaanBadanController` dinamai ulang) yang mengarah ke `BariksaBadanController` tak bereksistensi sudah **dihapus** dari `routes/web.php` — tapi permission key `bariksa-badan` di `PermissionSeeder` masih tersisa (yatim, tidak dipakai rute manapun, masih tersinkron ke role `user` di database) dan belum dibersihkan.
2. **Validasi jenis barang kondisional** (§9.2) memakai daftar nama string hardcode, kini terkumpul di model `DetailPencacahan` (`JENIS_BARANG_CUKAI` untuk kategori cetak, `JENIS_BARANG_KONDISIONAL_LAIN` untuk pilih view) — sudah satu tempat, tapi tetap berbasis nama — perubahan nama jenis barang di data referensi berisiko tidak sinkron dengan daftar hardcode ini.
3. **LPP tidak punya tanggal default otomatis** (§6.3) — satu-satunya modul di rangkaian LPHP–LHP yang form create-nya tidak mem-prefill tanggal, kemungkinan celah yang terlewat saat fix "penanggalan lpp sd lhp" diterapkan ke modul lain.
4. **Database Explorer (§11.5) tidak membatasi tabel yang bisa dilihat** — termasuk tabel sistem seperti `jobs`, `cache`, `sessions` bisa dibuka oleh admin. Pertimbangkan membatasi daftar tabel yang boleh diakses.
5. **Insiden keamanan data pegawai (sudah ditangani, perlu tindak lanjut operasional):** seeder lama (`UserSeeder`, `PetugasSeeder`, `SbpSeeder`) yang berisi nama & NIP asli pegawai — dan memakai NIP sebagai password login default — sudah **dihapus total dari seluruh riwayat git** via `git-filter-repo`. Namun jika `UserSeeder` pernah dijalankan di database produksi sebelum penghapusan ini, password ke-11 akun tersebut (=NIP asli, yang notabene semi-publik) harus dianggap bocor dan **wajib dirotasi secara operasional** — ini tidak bisa diverifikasi/diselesaikan lewat perubahan kode semata.
6. **Rate limiting hanya di endpoint login** (§3.3) — route lain (form CRUD, endpoint AJAX) tidak dibatasi; risiko brute-force/abuse tetap ada di luar login jika aplikasi diekspos ke jaringan yang lebih luas.
7. **APP_DEBUG di produksi belum ditegakkan secara teknis** — `AppServiceProvider::warnIfDebugEnabledInProduction()` hanya menulis `Log::warning(...)` saat boot jika `APP_ENV=production` dan `APP_DEBUG=true` terdeteksi, bukan `abort()`/mencegah request. Checklist manual ada di `docs/deployment.md`, tapi tidak ada enforcement otomatis di level kode.
9. ~~Parameter `setPaper()` kode mati / `@page size` bervariasi~~ — **sudah dibereskan**: ukuran kertas dipusatkan di `CetakF4Pdf` dan `@page size` dihapus dari template portrait (lihat catatan di §5.5).

---
*Pembaruan terbaru (2026-11-25): **Referensi Penandatangan** (§6.6), Petugas 1/2 SPLIT wajib berbeda dan urutan isiannya di form (§6.1), serta koreksi rujukan bagian dan status permission `database` di dokumen ini.*

*Pembaruan sebelumnya (2026-10-25): refaktor modul Pencacahan — logika dipindah ke `PencacahanService` & `PencacahanCetakService`, perbaikan N+1 (eager load media pivot, cache field kondisional di klien), daftar jenis barang kondisional dipusatkan di `DetailPencacahan` (§9), plus halaman daftar & cetak gabungan berkas SBP via `BerkasSbpService` (§5.6) dan tes browser terkait (§11.9).*

*Pembaruan sebelumnya (2026-10-07): modul **Saksi/Kuasa** pada SBP (model `Saksi`, modal input, sinkronisasi saat edit, tampil di cetak SBP — §5.2, §5.3, §5.5), penghapusan penyimpanan foto generasi lama beserta pemindahan JS upload foto ke `resources/js` yang disisipkan inline (§11.3, §11.4), dan tes browser Laravel Dusk untuk setiap modul (§11.9).*

---
*Pembaruan sebelumnya (2026-10-02): refactor pengujian & CI — helper test bersama (`MenyiapkanDataUji`), unit test nyata untuk `TerbilangHelper` menggantikan `ExampleTest`, job lint Pint + pemisahan suite Unit/Feature di GitHub Actions (§11.9).*

*Dokumen ini dihasilkan dari pembacaan langsung struktur kode (routes, controllers, models, services, migrations), terakhir diperbarui 2026-10-02 mengikuti: perombakan validasi & notifikasi error form (pesan Bahasa Indonesia manusiawi, notifikasi per-field, penyelarasan `required` HTML↔server, pemblokiran JS untuk sub-form modal, penghapusan notifikasi error duplikat — §11.8), pembersihan rute `bariksa-badan` yang mati (§13.1), serta penambahan feature test render untuk seluruh modul create/edit + perbaikan dua bug produksi yang terungkap olehnya (kolom `NOT NULL` tanpa nilai default di `ref_jenis_barang.nomor_urut` dan `petugas.pangkat/golongan/jabatan`).
Sesi yang sama juga mengoreksi dokumentasi ukuran kertas cetak PDF — ternyata dikontrol CSS `@page` di tiap template (~215mm×330mm, konsisten di semua modul termasuk Pemeriksaan Badan), bukan parameter `setPaper()` PHP yang ternyata kode mati (§5.5, §13.9).
Pembaruan besar sebelumnya (2026-09-27): sistem login/role/permission granular, rangkaian modul penyidikan LPHP→LP→LPP→LPF→SPLIT→LHP, activity log, rate limiter login, cache (referensi + role summary), ekstraksi `ChecklistSbpController`, cetak BAST rangkap 2, dan perubahan zona waktu aplikasi ke Asia/Jakarta. Untuk detail implementasi presisi, rujuk file sumber terkait di setiap bagian.*

---

[[[Riwayat Pembaharuan]]]

*(Disusun dari riwayat git, urut dari awal project sampai terbaru. Waktu mengikuti stempel commit.)*

[[Tanggal 10 Desember 2025, 01:10]]
Workspace diinisialisasi lewat Firebase Studio.

[[Tanggal 13 Januari 2026, 10:10 – 17:38]]
Initial commit. Merapikan tampilan dan menambah bagian Dugaan Pelanggaran. Integrasi template admin CoreUI, paginasi kustom, dan modal CoreUI.

[[Tanggal 14 Januari 2026, 08:08 – 17:05]]
CRUD Data Petugas (perbaikan modal tambah/edit), dropdown petugas di form SBP, jenis satuan dan pengurutan data SBP, fitur edit/update SBP, `PetugasSeeder`.

[[Tanggal 15 Januari 2026, 04:51 – 09:40]]
Format nomor SBP dan perbaikan regex, penomoran otomatis BA Riksa dan BA lainnya, pembuatan PDF dan pratinjau cetak.

[[Tanggal 16 – 17 Januari 2026]]
Peringatan data duplikat di input/edit SBP. Kolom `nomor_sbp_int` dibuat dan kolom `tahun_sbp` dihapus. `id_petugas` terintegrasi ke SBP dan template, format NIP bertitik spasi, tetap di halaman yang sama setelah operasi CRUD.

[[Tanggal 19 Januari 2026, 04:12 – 13:46]]
Pratinjau BA Tegah dan BA Segel, kolom kota/kecamatan diganti nama, pratinjau dan tombol cetak disatukan (cetak semua dokumen), form SBP dipecah menjadi partial.

[[Tanggal 20 Januari 2026, 15:39 – 19:01]]
Migrasi `sbp`, `bast`, `pangkat`, `petugas`; nama tabel diubah ke bentuk tunggal; perbaikan zona waktu di env/config; penyederhanaan pratinjau cetak dan build produksi.

[[Tanggal 21 Januari 2026, 09:01 – 10:12]]
Template SBP diubah. Fitur Checklist Kelengkapan Berkas SBP dan PDF-nya.

[[Tanggal 23 Januari 2026, 05:21 – 17:32]]
Modal pilih pelanggaran + seeder (`RefPelanggaran`), ikon aplikasi baru, BAST boleh `nullable`, modal konfirmasi hapus universal, perbaikan sidebar dan template cetak.

[[Tanggal 24 – 25 Januari 2026]]
Cetak BAST (kondisional), perbaikan tombol hapus dan cascade delete, fitur cetak BA Musnah.

[[Tanggal 26 – 28 Januari 2026]]
Validasi unik pada pembaruan pelanggaran, halaman Referensi Satuan dan integrasinya ke form SBP, tombol/modal BA Musnah, prefix nomor Surat Perintah.

[[Tanggal 30 Januari 2026, 02:41 – 09:43]]
Fitur LPT pertama. Constraint unique dihapus dan validasi SBP diperbarui.

[[Tanggal 5 – 10 Februari 2026]]
Penamaan ulang LPT dan perbaikan penghapusan BAST. Soft delete dan jenis LPT, fitur upload foto LPT, cetak LPT, validasi foto, perbaikan index.

[[Tanggal 18 – 24 Februari 2026]]
Perbaikan foto LPT. Referensi Surat Perintah (SPRIN) dengan auto-pilih di input SBP. Perbaikan CRUD Petugas dan ikon aplikasi.

[[Tanggal 27 Februari 2026, 06:30 – 09:10]]
CRUD Pemeriksaan Badan (daftar kewarganegaraan statis dalam bahasa Indonesia), integrasi Surat Perintah, refaktor pratinjau PDF.

[[Tanggal 3 – 14 Maret 2026]]
Refaktor pratinjau PDF (Pemeriksaan Badan), pratinjau memakai pdf.js, perbaikan header dan menu.

[[Tanggal 16 – 17 Maret 2026]]
Perbaikan input/edit SBP, fitur auto checklist, perbaikan LPT (merge `buat-lpt`), modal hapus universal di Pemeriksaan Badan, tombol "ambil nomor" terakhir.

[[Tanggal 18 Maret 2026, 10:37]]
Modul Pencacahan dimulai (initial pencacahan).

[[Tanggal 24 – 31 Maret 2026]]
Upload foto Pencacahan, perbaikan pengambilan nomor terakhir, edit/foto LPT, refaktor pdf.js, perbaikan komoditas SBP, refaktor LPT dan input SBP, refaktor detail pencacahan dan jenis barang.

[[Tanggal 6 – 13 April 2026]]
Pengembangan Pencacahan, perbaikan tampilan Database Explorer, Referensi Tarif Cukai, tabel `detail_pencacahan`, fix isian detail barang, perbaikan template/ikon print, perbaikan BAST/BA Musnah pada edit, UI CoreUI pada form, penambahan ST di pencacahan, perbaikan format penomoran.

[[Tanggal 17 – 27 April 2026]]
Template cetak Pencacahan, perbaikan kode komoditi dan migrasi tabel pencacahan, kolom "giat" BA Cacah, fitur edit pencacahan, satuan default per jenis barang, kondisi barang.

[[Tanggal 2 – 9 Mei 2026]]
Perbaikan tombol hapus BAST/BA Musnah, label kota/kabupaten dan kecamatan, perbaikan `TerbilangHelper`, **perbaikan bug kritis hapus SBP↔BAST (soft delete)**, perbaikan paginasi, penyesuaian edit Pemeriksaan Badan, **Dashboard** (grafik, perbaikan MMEA).

[[Tanggal 21 – 23 Mei 2026]]
Perbaikan warna ikon/tema, fitur pencarian Data SBP, nomor identitas disimpan sebagai string, foto LPT dipindah dari publik ke privat.

[[Tanggal 4 – 30 Juni 2026]]
Perbaikan tombol kembali Data SBP, download/export Excel, penanganan petugas yang sudah pindah, penomoran edit BA Riksa Badan.

[[Tanggal 20 Juli 2026]]
Environment dev pindah ke Codespace (Docker diganti devcontainer). Fitur Cetak Label Barang dan perbaikan elemennya.

[[Tanggal 3 – 8 Agustus 2026]]
Penamaan lokasi penindakan untuk bandara. Perbaikan jumlah barang, kompresi foto, index, detail barang, halaman show Pencacahan. Lampiran Pabean, auto-isi input detail, perbaikan narasi LPT, laporan WhatsApp (flash report), refaktor SBP.

[[Tanggal 16 Agustus 2026]]
Upload foto universal berbasis **Spatie MediaLibrary** untuk LPT dan Pencacahan; perbaikan bug Pencacahan.

[[Tanggal 24 Agustus 2026]]
Blueprint.md pertama kali dibuat dan diperbarui, refaktor Pemeriksaan Badan (`bariksa`), debugging LPT, perbaikan CSS template cetak agar tidak terpotong.

[[Tanggal 7 – 8 September 2026]]
Modul **LPHP** dan **Laporan Pelanggaran (LP)** (merge `lphp_lp`), perubahan "pabean" menjadi "kepabeanan", perbaikan tampilan LP dan checklist berkas.

[[Tanggal 21 – 25 September 2026, pagi]]
Perbaikan PDF terpotong dan template tanda tangan lampiran BA Cacah. Rangkaian **LPP → LPF → SPLIT → LHP** beserta cetak Berkas Penyidikan (merge PR #1 `lpp_sd_lhp`), tanggal otomatis LPHP/LP (+6 hari dari tanggal SBP), uraian barang diambil dari LPHP, update checklist berkas, perbaikan penanggalan dan modal pilih SBP sampai SPLIT.

[[Tanggal 25 September 2026, 08:09 – 10:12]]
**Login page** dan **Activity Log**, redesign login, **User**, **Role/Permission**, **cache** (referensi dan ringkasan role), **rate limiter** login, seeder user, pembersihan cache role setelah sync permission.

[[Tanggal 27 September 2026]]
Perbaikan regresi tes akibat middleware `auth`, checklist deployment produksi + peringatan `APP_DEBUG`, feature test Pencacahan, **GitHub Actions CI**, penghapusan seeder berisi data pegawai asli dari repo (security), refaktor checklist berkas, BAST dicetak 2 kali, zona waktu aplikasi ke Asia/Jakarta (UTC+7), update blueprint.

[[Tanggal 2 Oktober 2026, 07:11 – 11:00]]
Validasi error yang lebih manusiawi dan notifikasi per-field, perbaikan `required` di edit Pemeriksaan Badan, feature test render seluruh modul create/edit, ukuran kertas F4 dipusatkan di `CetakF4Pdf`, refaktor feature/unit test dan CI, update blueprint.

[[Tanggal 6 Oktober 2026, 15:23 – 15:33]]
Fitur **Saksi/Kuasa** pada SBP dan pembaruan template cetak SBP.

[[Tanggal 7 Oktober 2026, 06:18 – 07:12]]
Perbaikan submit SBP, instalasi **Laravel Dusk** dan tes browser untuk setiap modul, perbaikan foto LPT, tes browser foto BA Cacah, penghapusan penyimpanan foto generasi lama (non-Spatie), dan pembaruan blueprint (modul Saksi, Dusk, JS upload foto).

[[Tanggal 22 Oktober 2026, 04:58]]
Tombol **cetak checklist** berkas SBP: halaman daftar berkas (`sbp.berkas.index`) dan cetak gabungan Checklist–LHP (`sbp.berkas.cetak`) lewat `BerkasSbpService`; rute `sbp.pdf.checklist` digantikan. Disertai feature test dan tes browser.

[[Tanggal 25 Oktober 2026, 16:33 – 16:57]]
Perbaikan N+1 pada Pencacahan (cache field kondisional per jenis barang di form, eager load media pivot SBP di `show()`/`cetak()`). Refaktor: logika store/update/destroy ke `PencacahanService`, logika cetak BA Cacah ke `PencacahanCetakService`, daftar view kondisional ke `DetailPencacahan::JENIS_BARANG_KONDISIONAL_LAIN`. Tes browser baru untuk 30 barang berbeda (cache) dan edit 30 barang tersimpan.

[[Tanggal 25 November 2026]]
Fitur **Referensi Penandatangan**: petugas default per dokumen LPHP s.d. LHP untuk mengisi form create, dan aturan Petugas 1/2 SPLIT wajib berbeda (§6.6). Urutan isian SPLIT di form: Pelaksana kiri, Penanggung Jawab kanan. Feature test dan tes browser baru, serta koreksi rujukan bagian di blueprint.
