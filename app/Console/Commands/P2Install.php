<?php

namespace App\Console\Commands;

use App\Models\ProfilKantor;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PangkatGolonganSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PopulateJenisBarangSatuanDefaultSeeder;
use Database\Seeders\RefJenisBarangSeeder;
use Database\Seeders\RefPelanggaranSeeder;
use Database\Seeders\RefSatuanSeeder;
use Database\Seeders\RefTarifCukaiSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Instalasi / pembaruan aplikasi untuk satu kantor:
 * database → data referensi → Profil Kantor → akun admin pertama.
 *
 * Aman dijalankan berulang: migrasi hanya menjalankan yang belum, seeder tidak
 * menimpa data yang sudah ada, dan admin hanya dibuat bila belum ada admin.
 */
class P2Install extends Command
{
    protected $signature = 'p2:install
        {--profil= : File JSON berisi isian Profil Kantor (kunci = nama kolom, mis. "nama_kantor")}
        {--lewati-profil : Jangan menanyakan Profil Kantor}
        {--admin-nip= : NIP admin pertama}
        {--admin-nama= : Nama admin pertama}
        {--admin-password= : Password admin pertama (kosongkan agar dibuat acak & wajib diganti)}';

    protected $description = 'Siapkan database, data referensi, Profil Kantor dan akun admin pertama';

    public function handle(): int
    {
        $this->siapkanAppKey();
        $this->siapkanFileSqlite();

        $this->components->info('1/4 Migrasi database');
        $this->call('migrate', ['--force' => true]);

        $this->components->info('2/4 Data referensi');
        $this->isiDataReferensi();

        $this->components->info('3/4 Profil Kantor');
        if (! $this->isiProfilKantor()) {
            return self::FAILURE;
        }

        $this->components->info('4/4 Akun admin');
        if (! $this->buatAdminPertama()) {
            return self::FAILURE;
        }

        $this->newLine();
        $this->components->info('Instalasi selesai. Jalankan aplikasi lalu login dengan NIP admin.');
        $this->line('  Profil Kantor & logo dapat diubah kapan saja di menu System → Profil Kantor.');
        $this->line('  Daftar kota/kecamatan wilayah kerja: menu Referensi → Referensi Kota/Kecamatan.');

        return self::SUCCESS;
    }

    private function siapkanAppKey(): void
    {
        if (config('app.key')) {
            return;
        }

        if (! File::exists(base_path('.env'))) {
            $this->components->warn('APP_KEY kosong dan file .env tidak ada. Salin .env.example ke .env lalu jalankan ulang.');

            return;
        }

        $this->call('key:generate', ['--force' => true]);
    }

    private function siapkanFileSqlite(): void
    {
        $default = config('database.default');
        if (config("database.connections.{$default}.driver") !== 'sqlite') {
            return;
        }

        $path = config("database.connections.{$default}.database");
        if ($path && $path !== ':memory:' && ! File::exists($path)) {
            File::ensureDirectoryExists(dirname($path));
            File::put($path, '');
            $this->components->info("File database SQLite dibuat: {$path}");
        }
    }

    private function isiDataReferensi(): void
    {
        // Role admin & user sudah dibuat oleh migration, jadi penanda instalasi baru
        // adalah tabel permission_role yang masih kosong (role admin tidak memakainya,
        // sehingga kosong = belum ada hak akses yang diatur). Ini juga memperbaiki
        // instalasi yang role 'user'-nya terlanjur tanpa permission.
        if (DB::table('permission_role')->doesntExist()) {
            // Instalasi baru: permission role, dan semua referensi.
            $this->call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);

            return;
        }

        // Instalasi lama: RoleSeeder sengaja tidak dijalankan karena akan menimpa
        // pengaturan permission role yang sudah diatur admin. Seeder lain hanya
        // mengisi tabel yang masih kosong / permission yang belum ada.
        foreach ([
            PermissionSeeder::class,
            RefSatuanSeeder::class,
            RefJenisBarangSeeder::class,
            PopulateJenisBarangSatuanDefaultSeeder::class,
            PangkatGolonganSeeder::class,
            RefPelanggaranSeeder::class,
            RefTarifCukaiSeeder::class,
        ] as $seeder) {
            $this->call('db:seed', ['--class' => $seeder, '--force' => true]);
        }
    }

    private function isiProfilKantor(): bool
    {
        $profil = ProfilKantor::query()->findOrFail(1);
        $data = $profil->only(array_keys(ProfilKantor::LABEL));

        if ($file = $this->option('profil')) {
            if (! File::exists($file)) {
                $this->components->error("File profil tidak ditemukan: {$file}");

                return false;
            }
            $json = json_decode(File::get($file), true);
            if (! is_array($json)) {
                $this->components->error('File profil bukan JSON objek yang valid.');

                return false;
            }
            $tidakDikenal = array_diff(array_keys($json), array_keys(ProfilKantor::LABEL));
            if ($tidakDikenal) {
                $this->components->warn('Kunci diabaikan (tidak dikenal): '.implode(', ', $tidakDikenal));
            }
            $data = array_merge($data, array_intersect_key($json, ProfilKantor::LABEL));
        } elseif ($this->option('lewati-profil') || ! $this->input->isInteractive()) {
            $this->line('  Profil Kantor tidak diubah (saat ini: '.$profil->nama_kantor_singkat.').');

            return true;
        } elseif ($this->confirm('Isi Profil Kantor sekarang? (nilai dalam [kurung] dipakai bila langsung Enter)', true)) {
            foreach (ProfilKantor::LABEL as $field => $label) {
                $wajib = in_array($field, ProfilKantor::WAJIB, true) ? '' : ' (opsional, isi "-" untuk mengosongkan)';
                $jawaban = $this->ask($label.$wajib, $data[$field] ?? null);
                $data[$field] = $jawaban === '-' ? null : $jawaban;
            }
        } else {
            return true;
        }

        $validator = Validator::make($data, ProfilKantor::rules(), [], ProfilKantor::LABEL);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $pesan) {
                $this->components->error($pesan);
            }

            return false;
        }

        $profil->update($validator->validated());
        $this->components->info('Profil Kantor disimpan: '.$profil->nama_kantor_singkat);
        $this->line('  Contoh nomor SBP baru: '.$profil->nomor('SBP', 1, (int) date('Y'), 'kantor'));

        return true;
    }

    private function buatAdminPertama(): bool
    {
        $adminRole = Role::query()->where('is_admin', true)->orderBy('id')->first();
        if (! $adminRole) {
            $this->components->error('Role admin tidak ditemukan. Jalankan ulang tanpa mengubah tabel roles.');

            return false;
        }

        $jumlahAdmin = User::query()->whereIn('role_id', Role::query()->where('is_admin', true)->select('id'))->count();
        if ($jumlahAdmin > 0) {
            $this->line("  Sudah ada {$jumlahAdmin} akun admin, tidak membuat akun baru.");

            return true;
        }

        $nip = $this->option('admin-nip') ?? ($this->input->isInteractive() ? $this->ask('NIP admin (dipakai sebagai username)') : null);
        $nama = $this->option('admin-nama') ?? ($this->input->isInteractive() ? $this->ask('Nama admin') : null);
        $password = $this->option('admin-password');
        if ($password === null && $this->input->isInteractive()) {
            $password = $this->secret('Password admin (minimal 8 karakter; kosongkan agar dibuat acak)') ?: null;
        }

        $validator = Validator::make(
            ['nip' => $nip, 'nama' => $nama, 'password' => $password],
            [
                'nip' => ['required', 'string', 'max:20', 'regex:/^\S+$/', Rule::unique('users', 'nip')],
                'nama' => ['required', 'string', 'max:255'],
                'password' => ['nullable', 'string', 'min:8', Rule::notIn([(string) $nip])],
            ],
            ['nip.regex' => 'NIP tidak boleh mengandung spasi.', 'password.not_in' => 'Password tidak boleh sama dengan NIP.'],
            ['nip' => 'NIP', 'nama' => 'Nama', 'password' => 'Password'],
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $pesan) {
                $this->components->error($pesan);
            }
            $this->line('  Contoh: php artisan p2:install --admin-nip=199001012020121001 --admin-nama="Nama Admin"');

            return false;
        }

        $admin = new User(['name' => $nama, 'nip' => $nip, 'role_id' => $adminRole->id]);

        if ($password === null) {
            $passwordAwal = $admin->aturPasswordAwal();
            $this->components->info("Akun admin dibuat. NIP: {$nip}");
            $this->components->warn("Password awal: {$passwordAwal}  (hanya ditampilkan sekali, wajib diganti saat login pertama)");
        } else {
            $admin->forceFill(['password' => $password, 'must_change_password' => false])->save();
            $this->components->info("Akun admin dibuat. NIP: {$nip}");
        }

        return true;
    }
}
