<?php

namespace Tests\Feature;

use App\Models\PangkatGolongan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Password awal akun: acak (bukan NIP), ditampilkan sekali ke admin, dan wajib
 * diganti pemilik akun sebelum bisa membuka menu lain.
 */
class PasswordAwalTest extends TestCase
{
    private Role $adminRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = $this->loginSebagaiAdmin()->role;
    }

    public function test_user_baru_mendapat_password_acak_yang_ditampilkan_sekali(): void
    {
        $response = $this->post(route('user-management.store'), [
            'name' => 'User Baru', 'nip' => '555555', 'role_id' => $this->adminRole->id,
        ])->assertSessionHas('password_awal');

        $password = session('password_awal')['password'];
        $user = User::firstWhere('nip', '555555');

        $this->assertMatchesRegularExpression('/^[A-Za-z2-9]{10}$/', $password);
        $this->assertFalse(Hash::check('555555', $user->password), 'password tidak boleh sama dengan NIP');
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertTrue($user->must_change_password);

        $this->followRedirects($response)->assertSee($password);
        $this->get(route('user-management.index'))->assertDontSee($password);
    }

    public function test_reset_password_membuat_password_acak_baru(): void
    {
        $target = User::factory()->create(['role_id' => $this->adminRole->id, 'nip' => '777777']);
        $hashLama = $target->password;

        $this->put(route('user-management.reset-password', $target->id))->assertSessionHas('password_awal');

        $target->refresh();
        $this->assertNotSame($hashLama, $target->password);
        $this->assertTrue(Hash::check(session('password_awal')['password'], $target->password));
        $this->assertFalse(Hash::check('777777', $target->password));
        $this->assertTrue($target->must_change_password);
    }

    public function test_akun_dari_data_petugas_juga_memakai_password_acak(): void
    {
        $pangkat = PangkatGolongan::create(['pangkat' => 'Penata', 'golongan' => 'III/c']);

        $this->post(route('petugas.store'), [
            'nama' => 'Petugas Baru', 'nip' => '123456789012345678', 'pangkat_golongan_id' => $pangkat->id, 'buat_user' => '1',
        ])->assertSessionHas('password_awal');

        $user = User::firstWhere('nip', '123456789012345678');
        $this->assertTrue($user->must_change_password);
        $this->assertFalse(Hash::check('123456789012345678', $user->password));
    }

    public function test_user_dengan_password_awal_diarahkan_ke_profil(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'nip' => '888888']);
        $password = $user->aturPasswordAwal();
        $this->actingAs($user);

        $this->get(route('dashboard'))->assertRedirect(route('profile.edit'));
        $this->get(route('ref-kota.index'))->assertRedirect(route('profile.edit'));
        $this->getJson(route('lokasi.kecamatan', ['kota' => 'Pidie']))->assertForbidden();
        $this->get(route('profile.edit'))->assertOk()->assertSee('password awal');

        // Password baru tidak boleh sama dengan password lama atau NIP.
        $this->put(route('profile.update-password'), [
            'current_password' => $password, 'password' => $password, 'password_confirmation' => $password,
        ])->assertSessionHasErrors('password');
        $this->put(route('profile.update-password'), [
            'current_password' => $password, 'password' => '88888888', 'password_confirmation' => '88888888',
        ])->assertSessionHasNoErrors();
        $this->assertFalse($user->fresh()->must_change_password, 'NIP 888888 ≠ 88888888, jadi diterima');

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_password_baru_sama_dengan_nip_ditolak(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'nip' => '12345678']);
        $password = $user->aturPasswordAwal();
        $this->actingAs($user);

        $this->put(route('profile.update-password'), [
            'current_password' => $password, 'password' => '12345678', 'password_confirmation' => '12345678',
        ])->assertSessionHasErrors('password');
        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_logout_tetap_bisa_sebelum_ganti_password(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'nip' => '888889']);
        $user->aturPasswordAwal();
        $this->actingAs($user);

        $this->post(route('logout'))->assertRedirect();
        $this->assertGuest();
    }
}
