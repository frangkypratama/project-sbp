<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Petugas;
use App\Models\Role;
use App\Models\User;
use Tests\TestCase;

/**
 * Smoke test untuk halaman administrasi sistem (khusus admin): User
 * Management, Role Management, Activity Log, dan Database Explorer.
 */
class AdminManagementTest extends TestCase
{
    private Role $adminRole;

    protected function setUp(): void
    {
        parent::setUp();

        $user = $this->loginSebagaiAdmin();
        $this->adminRole = $user->role;
    }

    // ─────────────────────────── User Management ───────────────────────────

    public function test_index_user_management_render_ok(): void
    {
        $this->get(route('user-management.index'))->assertOk();
    }

    public function test_store_user_dengan_data_valid_berhasil(): void
    {
        $response = $this->post(route('user-management.store'), [
            'name' => 'User Baru',
            'nip' => '555555',
            'role_id' => $this->adminRole->id,
        ]);

        $response->assertRedirect(route('user-management.index'));
        $this->assertDatabaseHas('users', ['nip' => '555555']);
    }

    public function test_update_user_dengan_data_valid_berhasil(): void
    {
        $target = User::factory()->create(['role_id' => $this->adminRole->id, 'nip' => '666666']);

        $response = $this->put(route('user-management.update', $target->id), [
            'name' => 'Nama Diperbarui',
            'nip' => $target->nip,
            'role_id' => $this->adminRole->id,
        ]);

        $response->assertRedirect(route('user-management.index'));
        $this->assertDatabaseHas('users', ['id' => $target->id, 'name' => 'Nama Diperbarui']);
    }

    public function test_reset_password_user_berhasil(): void
    {
        $target = User::factory()->create(['role_id' => $this->adminRole->id, 'nip' => '777777']);

        $response = $this->put(route('user-management.reset-password', $target->id));

        $response->assertRedirect(route('user-management.index'));
    }

    public function test_admin_terakhir_tidak_bisa_dihapus(): void
    {
        // Hanya ada satu admin (yang sedang login): menghapusnya harus ditolak.
        $response = $this->delete(route('user-management.destroy', $this->user()->id));

        $response->assertRedirect(route('user-management.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->user()->id]);
    }

    public function test_admin_terakhir_tidak_bisa_diturunkan_rolenya(): void
    {
        $roleUser = Role::firstOrCreate(['name' => 'user'], ['label' => 'User', 'is_admin' => false]);
        $admin = $this->user();

        $response = $this->put(route('user-management.update', $admin->id), [
            'name' => $admin->name,
            'nip' => $admin->nip,
            'role_id' => $roleUser->id,
        ]);

        $response->assertSessionHas('error');
        $this->assertSame($this->adminRole->id, $admin->fresh()->role_id);
    }

    public function test_admin_terakhir_boleh_ubah_data_selama_tetap_admin(): void
    {
        $admin = $this->user();

        $this->put(route('user-management.update', $admin->id), [
            'name' => 'Nama Baru',
            'nip' => $admin->nip,
            'role_id' => $this->adminRole->id,
        ])->assertSessionMissing('error');

        $this->assertSame('Nama Baru', $admin->fresh()->name);
    }

    public function test_admin_boleh_hapus_admin_lain_selama_masih_ada_admin(): void
    {
        $lain = User::factory()->create(['role_id' => $this->adminRole->id, 'nip' => '888881']);

        $this->delete(route('user-management.destroy', $lain->id))->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $lain->id]);
    }

    public function test_admin_boleh_turunkan_admin_lain_selama_masih_ada_admin(): void
    {
        $roleUser = Role::firstOrCreate(['name' => 'user'], ['label' => 'User', 'is_admin' => false]);
        $lain = User::factory()->create(['role_id' => $this->adminRole->id, 'nip' => '888882']);

        $this->put(route('user-management.update', $lain->id), [
            'name' => $lain->name,
            'nip' => $lain->nip,
            'role_id' => $roleUser->id,
        ])->assertSessionMissing('error');

        $this->assertSame($roleUser->id, $lain->fresh()->role_id);
    }

    public function test_admin_boleh_hapus_dan_ubah_user_non_admin(): void
    {
        $roleUser = Role::firstOrCreate(['name' => 'user'], ['label' => 'User', 'is_admin' => false]);
        $biasa = User::factory()->create(['role_id' => $roleUser->id, 'nip' => '888883']);
        $biasa2 = User::factory()->create(['role_id' => $roleUser->id, 'nip' => '888884']);

        $this->put(route('user-management.update', $biasa->id), [
            'name' => 'Biasa Diubah',
            'nip' => $biasa->nip,
            'role_id' => $roleUser->id,
        ])->assertSessionMissing('error');
        $this->delete(route('user-management.destroy', $biasa2->id))->assertSessionHas('success');

        $this->assertSame('Biasa Diubah', $biasa->fresh()->name);
        $this->assertDatabaseMissing('users', ['id' => $biasa2->id]);
    }

    public function test_admin_tetap_tidak_bisa_hapus_akun_sendiri_walau_ada_admin_lain(): void
    {
        User::factory()->create(['role_id' => $this->adminRole->id, 'nip' => '888885']);

        $this->delete(route('user-management.destroy', $this->user()->id))->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $this->user()->id]);
    }

    public function test_admin_boleh_turunkan_role_sendiri_bila_masih_ada_admin_lain(): void
    {
        $roleUser = Role::firstOrCreate(['name' => 'user'], ['label' => 'User', 'is_admin' => false]);
        User::factory()->create(['role_id' => $this->adminRole->id, 'nip' => '888886']);
        $admin = $this->user();

        $this->put(route('user-management.update', $admin->id), [
            'name' => $admin->name,
            'nip' => $admin->nip,
            'role_id' => $roleUser->id,
        ])->assertSessionMissing('error');

        $this->assertSame($roleUser->id, $admin->fresh()->role_id);
    }

    // ─────────────────────────── Role Management ───────────────────────────

    public function test_index_role_management_render_ok(): void
    {
        Permission::create(['key' => 'contoh', 'label' => 'Contoh', 'group' => 'Uji']);

        $this->get(route('role-management.index'))->assertOk();
    }

    public function test_store_role_dengan_data_valid_berhasil(): void
    {
        $permission = Permission::create(['key' => 'contoh', 'label' => 'Contoh', 'group' => 'Uji']);

        $response = $this->post(route('role-management.store'), [
            'label' => 'Role Uji',
            'permissions' => [$permission->id],
        ]);

        $response->assertRedirect(route('role-management.index'));
        $this->assertDatabaseHas('roles', ['label' => 'Role Uji']);
    }

    public function test_update_role_dengan_data_valid_berhasil(): void
    {
        $role = Role::create(['name' => 'role-uji', 'label' => 'Role Lama', 'is_admin' => false]);

        $response = $this->put(route('role-management.update', $role->id), [
            'label' => 'Role Diperbarui',
            'permissions' => [],
        ]);

        $response->assertRedirect(route('role-management.index'));
        $this->assertDatabaseHas('roles', ['id' => $role->id, 'label' => 'Role Diperbarui']);
    }

    // ─────────────────────────── Activity Log ───────────────────────────

    public function test_index_activity_log_render_ok(): void
    {
        ActivityLog::create([
            'user_id' => $this->user()->id,
            'action' => 'login',
            'subject_type' => null,
            'subject_id' => null,
            'changes' => null,
        ]);

        $this->get(route('activity-log.index'))->assertOk();
    }

    public function test_index_activity_log_dengan_filter_render_ok(): void
    {
        $response = $this->get(route('activity-log.index', [
            'action' => 'login',
            'tanggal_dari' => '2026-01-01',
            'tanggal_sampai' => '2026-12-31',
        ]));

        $response->assertOk();
    }

    // ─────────────────────────── Database Explorer ───────────────────────────

    public function test_index_database_explorer_render_ok(): void
    {
        $this->get(route('database.database'))->assertOk();
    }

    public function test_show_table_database_explorer_render_ok(): void
    {
        Petugas::create(['nama' => 'Petugas Uji', 'nip' => '111111']);

        $response = $this->get(route('database.table', 'petugas'));

        $response->assertOk();
        $response->assertSee('Petugas Uji');
    }

    public function test_show_table_yang_tidak_ada_mengembalikan_404(): void
    {
        $response = $this->get(route('database.table', 'tabel_tidak_ada'));

        $response->assertNotFound();
    }

    public function test_database_explorer_ditolak_untuk_user_non_admin(): void
    {
        $role = Role::updateOrCreate(['name' => 'user'], ['label' => 'User', 'is_admin' => false]);
        $role->permissions()->sync(Permission::pluck('id'));
        $biasa = User::factory()->create(['role_id' => $role->id, 'nip' => '777777']);

        $this->actingAs($biasa);

        $this->get(route('database.database'))->assertForbidden();
        $this->get(route('database.table', 'users'))->assertForbidden();
    }

    private function user(): User
    {
        return auth()->user();
    }
}
