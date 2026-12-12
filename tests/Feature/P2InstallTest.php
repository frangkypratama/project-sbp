<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\ProfilKantor;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class P2InstallTest extends TestCase
{
    private function fileProfil(array $data): string
    {
        $path = tempnam(sys_get_temp_dir(), 'profil').'.json';
        file_put_contents($path, json_encode($data));

        return $path;
    }

    public function test_instalasi_baru_non_interaktif(): void
    {
        $profil = $this->fileProfil([
            'nama_kantor_singkat' => 'KPPBC TMP B Contoh',
            'kota' => 'Kota Contoh',
            'kode_nomor_kantor' => 'KBC.9999',
            'kode_nomor_seksi' => 'KBC.999902',
        ]);

        $this->artisan('p2:install', [
            '--profil' => $profil,
            '--admin-nip' => '199001012020121001',
            '--admin-nama' => 'Admin Contoh',
            '--admin-password' => 'rahasia-kuat-1',
            '--no-interaction' => true,
        ])->assertSuccessful();

        $this->assertSame(['admin', 'user'], Role::orderBy('name')->pluck('name')->all());
        // Role 'user' harus mendapat semua permission (sebelumnya 0 karena RoleSeeder terlewat).
        $this->assertSame(Permission::count(), Role::firstWhere('name', 'user')->permissions()->count());
        $this->assertGreaterThan(0, Permission::count());
        $this->assertGreaterThan(0, DB::table('pangkat_golongan')->count());
        $this->assertGreaterThan(0, DB::table('ref_pelanggaran')->count());
        $this->assertGreaterThan(0, DB::table('ref_tarif_cukai')->count());

        $this->assertSame('Kota Contoh', ProfilKantor::current()->kota);
        $this->assertSame('KBC.9999', kantor('kode_nomor_kantor'));

        $admin = User::firstWhere('nip', '199001012020121001');
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Hash::check('rahasia-kuat-1', $admin->password));
        $this->assertFalse($admin->must_change_password);
    }

    public function test_tanpa_password_admin_dibuat_acak_dan_wajib_diganti(): void
    {
        $this->artisan('p2:install', ['--admin-nip' => '123', '--admin-nama' => 'Admin', '--no-interaction' => true])
            ->expectsOutputToContain('Password awal:')
            ->assertSuccessful();

        $this->assertTrue(User::firstWhere('nip', '123')->must_change_password);
    }

    public function test_dijalankan_ulang_tidak_menimpa_permission_role_dan_tidak_membuat_admin_baru(): void
    {
        $this->artisan('p2:install', ['--admin-nip' => '123', '--admin-nama' => 'Admin', '--admin-password' => 'password-1', '--no-interaction' => true])->assertSuccessful();

        // Admin mempersempit akses role 'user'.
        $roleUser = Role::firstWhere('name', 'user');
        $roleUser->permissions()->sync(Permission::where('key', 'sbp')->pluck('id'));

        $this->artisan('p2:install', ['--no-interaction' => true])
            ->expectsOutputToContain('Sudah ada 1 akun admin')
            ->assertSuccessful();

        $this->assertSame(['sbp'], $roleUser->permissions()->pluck('key')->all());
        $this->assertSame(1, User::count());
    }

    public function test_profil_tidak_valid_menggagalkan_instalasi(): void
    {
        $profil = $this->fileProfil(['kode_nomor_kantor' => 'KBC/01', 'nama_kantor' => '']);

        $this->artisan('p2:install', ['--profil' => $profil, '--no-interaction' => true])->assertFailed();

        $this->assertSame('KBC.0102', ProfilKantor::find(1)->kode_nomor_kantor);
    }

    public function test_tanpa_nip_admin_non_interaktif_gagal_dengan_petunjuk(): void
    {
        $this->artisan('p2:install', ['--no-interaction' => true])
            ->expectsOutputToContain('--admin-nip=')
            ->assertFailed();
    }

    public function test_mode_interaktif_menanyakan_profil_dan_admin(): void
    {
        $perintah = $this->artisan('p2:install')
            ->expectsConfirmation('Isi Profil Kantor sekarang? (nilai dalam [kurung] dipakai bila langsung Enter)', 'yes');

        foreach (ProfilKantor::LABEL as $field => $label) {
            $wajib = in_array($field, ProfilKantor::WAJIB, true) ? '' : ' (opsional, isi "-" untuk mengosongkan)';
            $jawaban = match ($field) {
                'kota' => 'Kota Interaktif',
                'faksimile' => '-',
                default => ProfilKantor::find(1)->{$field},
            };
            $perintah->expectsQuestion($label.$wajib, $jawaban);
        }

        $perintah->expectsQuestion('NIP admin (dipakai sebagai username)', '555')
            ->expectsQuestion('Nama admin', 'Admin Interaktif')
            ->expectsQuestion('Password admin (minimal 8 karakter; kosongkan agar dibuat acak)', 'password-interaktif')->expectsOutputToContain('Profil Kantor disimpan')
            ->assertSuccessful()
            ->run(); // dijalankan sekarang, bukan saat $perintah dihancurkan

        $this->assertSame('Kota Interaktif', ProfilKantor::find(1)->kota);
        $this->assertNull(ProfilKantor::find(1)->faksimile);
        $this->assertTrue(Hash::check('password-interaktif', User::firstWhere('nip', '555')->password));
    }
}
