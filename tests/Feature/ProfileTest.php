<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->loginSebagaiAdmin(['password' => bcrypt('password-lama')]);
    }

    /** Halaman profil harus render tanpa error. */
    public function test_edit_profile_render_ok(): void
    {
        $response = $this->get(route('profile.edit'));

        $response->assertOk();
        $response->assertSee($this->user->name);
    }

    /** Update nama dengan data valid harus berhasil. */
    public function test_update_nama_dengan_data_valid_berhasil(): void
    {
        $response = $this->put(route('profile.update'), ['name' => 'Nama Baru']);

        $response->assertRedirect(route('profile.edit'));
        $this->assertDatabaseHas('users', ['id' => $this->user->id, 'name' => 'Nama Baru']);
    }

    /** Update nama kosong harus ditolak validasi, bukan error 500. */
    public function test_update_nama_kosong_ditolak_validasi(): void
    {
        $response = $this->put(route('profile.update'), ['name' => '']);

        $response->assertSessionHasErrors(['name']);
    }

    /** Ganti password dengan current_password salah harus ditolak dengan pesan Indonesia. */
    public function test_update_password_dengan_current_password_salah_ditolak(): void
    {
        $response = $this->put(route('profile.update-password'), [
            'current_password' => 'salah',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ]);

        $response->assertSessionHasErrors(['current_password']);
    }

    /** Ganti password dengan data valid harus berhasil. */
    public function test_update_password_dengan_data_valid_berhasil(): void
    {
        $response = $this->put(route('profile.update-password'), [
            'current_password' => 'password-lama',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $this->assertTrue(Hash::check('password-baru', $this->user->fresh()->password));
    }
}
