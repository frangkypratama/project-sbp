<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class P2AdminTest extends TestCase
{
    private function roleUser(): Role
    {
        return Role::firstWhere('name', 'user');
    }

    public function test_buat_admin_baru_dengan_password(): void
    {
        $this->artisan('p2:admin', ['nip' => '1990 0101 2020', '--nama' => 'Admin Dua', '--password' => 'rahasia-123', '--no-interaction' => true])
            ->expectsOutputToContain('Akun admin dibuat')
            ->assertSuccessful();

        $admin = User::firstWhere('nip', '199001012020'); // spasi dibuang seperti saat login
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Hash::check('rahasia-123', $admin->password));
        $this->assertFalse($admin->must_change_password);
    }

    public function test_tanpa_password_dibuat_acak_dan_wajib_diganti(): void
    {
        $this->artisan('p2:admin', ['nip' => '555', '--nama' => 'Admin Acak', '--no-interaction' => true])
            ->expectsOutputToContain('Password awal:')
            ->assertSuccessful();

        $this->assertTrue(User::firstWhere('nip', '555')->must_change_password);
    }

    public function test_nip_sudah_ada_tanpa_timpa_tidak_diubah(): void
    {
        $user = User::factory()->create(['nip' => '777', 'role_id' => $this->roleUser()->id]);
        $hash = $user->password;

        $this->artisan('p2:admin', ['nip' => '777', '--no-interaction' => true])->assertFailed();

        $this->assertFalse($user->fresh()->isAdmin());
        $this->assertSame($hash, $user->fresh()->password);
    }

    public function test_timpa_menjadikan_admin_dan_reset_password(): void
    {
        $user = User::factory()->create(['nip' => '777', 'name' => 'Pegawai Lama', 'role_id' => $this->roleUser()->id]);

        $this->artisan('p2:admin', ['nip' => '777', '--timpa' => true, '--password' => 'baru-12345', '--no-interaction' => true])
            ->expectsOutputToContain('dijadikan admin')
            ->assertSuccessful();

        $user->refresh();
        $this->assertTrue($user->isAdmin());
        $this->assertSame('Pegawai Lama', $user->name);
        $this->assertTrue(Hash::check('baru-12345', $user->password));
        $this->assertSame(1, User::where('nip', '777')->count());
    }

    public function test_interaktif_konfirmasi_nip_yang_sudah_ada(): void
    {
        User::factory()->create(['nip' => '888', 'role_id' => $this->roleUser()->id]);

        $this->artisan('p2:admin')
            ->expectsQuestion('NIP admin (dipakai sebagai username)', '888')
            ->expectsConfirmation('Jadikan akun ini admin dan reset password-nya?', 'yes')
            ->expectsQuestion('Password (minimal 8 karakter; kosongkan agar dibuat acak)', '')
            ->expectsOutputToContain('Password awal:')
            ->assertSuccessful();

        $this->assertTrue(User::firstWhere('nip', '888')->must_change_password);
    }

    public function test_validasi_password_pendek_atau_sama_dengan_nip(): void
    {
        $this->artisan('p2:admin', ['nip' => '12345678', '--nama' => 'X', '--password' => 'pendek', '--no-interaction' => true])->assertFailed();
        $this->artisan('p2:admin', ['nip' => '12345678', '--nama' => 'X', '--password' => '12345678', '--no-interaction' => true])->assertFailed();
        $this->artisan('p2:admin', ['nip' => '12345678', '--no-interaction' => true])->assertFailed(); // nama wajib

        $this->assertSame(0, User::where('nip', '12345678')->count());
    }
}
