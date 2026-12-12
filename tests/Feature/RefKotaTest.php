<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\RefKota;
use App\Models\RefSatuan;
use App\Models\Role;
use App\Models\User;
use Tests\TestCase;

/**
 * Referensi Kota/Kecamatan: daftar lokasi penindakan di form SBP dibaca dari
 * database (sebelumnya tertulis di LokasiController), sehingga kantor lain
 * dapat mengisi wilayah kerjanya sendiri.
 */
class RefKotaTest extends TestCase
{
    public function test_isi_awal_sama_dengan_daftar_lama(): void
    {
        $this->assertSame(['Banda Aceh', 'Aceh Besar', 'Pidie', 'Pidie Jaya'], RefKota::cached()->pluck('nama')->all());
        $this->assertCount(9, RefKota::kecamatanUntuk('Banda Aceh'));
        $this->assertCount(23, RefKota::kecamatanUntuk('Aceh Besar'));
        $this->assertCount(23, RefKota::kecamatanUntuk('Pidie'));
        $this->assertCount(8, RefKota::kecamatanUntuk('Pidie Jaya'));
    }

    public function test_endpoint_kecamatan_membaca_referensi(): void
    {
        $this->loginSebagaiAdmin();

        $this->getJson(route('lokasi.kecamatan', ['kota' => 'Pidie Jaya']))
            ->assertOk()
            ->assertJsonCount(8)
            ->assertJsonFragment(['Meureudu']);

        $this->getJson(route('lokasi.kecamatan', ['kota' => 'Tidak Ada']))->assertOk()->assertExactJson([]);
        $this->getJson(route('lokasi.kecamatan'))->assertOk()->assertExactJson([]);
    }

    public function test_tambah_ubah_hapus_kota(): void
    {
        $this->loginSebagaiAdmin();

        $this->post(route('ref-kota.store'), [
            'nama' => 'Kota Contoh',
            'kecamatan' => "  Kecamatan A \n\nKecamatan B\r\nKecamatan A\nKecamatan C, Kecamatan D",
        ])->assertRedirect(route('ref-kota.index'))->assertSessionHasNoErrors();

        $kota = RefKota::firstWhere('nama', 'Kota Contoh');
        $this->assertSame(['Kecamatan A', 'Kecamatan B', 'Kecamatan C', 'Kecamatan D'], $kota->kecamatan);
        $this->assertSame(5, $kota->urutan, 'kota baru ditaruh di urutan terakhir');

        $this->getJson(route('lokasi.kecamatan', ['kota' => 'Kota Contoh']))->assertExactJson($kota->kecamatan);

        $this->put(route('ref-kota.update', $kota), ['nama' => 'Kota Contoh Baru', 'kecamatan' => 'Kecamatan Z'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['Kecamatan Z'], $kota->fresh()->kecamatan);
        $this->assertSame([], RefKota::kecamatanUntuk('Kota Contoh'), 'cache harus diperbarui setelah ubah');

        $this->delete(route('ref-kota.destroy', $kota))->assertRedirect(route('ref-kota.index'));
        $this->assertDatabaseMissing('ref_kota', ['id' => $kota->id]);
    }

    public function test_validasi_nama_unik_dan_kecamatan_wajib(): void
    {
        $this->loginSebagaiAdmin();

        $this->post(route('ref-kota.store'), ['nama' => 'Banda Aceh', 'kecamatan' => 'X'])->assertSessionHasErrors('nama');
        $this->post(route('ref-kota.store'), ['nama' => 'Kota Baru', 'kecamatan' => " \n , "])->assertSessionHasErrors('kecamatan_list');

        // Simpan ulang dengan nama sendiri tidak dianggap duplikat.
        $banda = RefKota::firstWhere('nama', 'Banda Aceh');
        $this->put(route('ref-kota.update', $banda), ['nama' => 'Banda Aceh', 'kecamatan' => 'Kuta Alam'])->assertSessionHasNoErrors();
    }

    public function test_halaman_index_dan_sidebar(): void
    {
        $this->loginSebagaiAdmin();

        $this->get(route('ref-kota.index'))->assertOk()->assertSee('Pidie Jaya')->assertSee('Meureudu');
        $this->get(route('dashboard'))->assertSee(route('ref-kota.index'));
    }

    public function test_akses_mengikuti_permission(): void
    {
        $role = Role::create(['name' => 'role-uji', 'label' => 'Role Uji', 'is_admin' => false]);
        $this->actingAs(User::factory()->create(['role_id' => $role->id, 'nip' => '777772']));

        $this->get(route('ref-kota.index'))->assertForbidden();
        $this->post(route('ref-kota.store'), ['nama' => 'X', 'kecamatan' => 'Y'])->assertForbidden();

        // Permission dibuat oleh migration, tanpa seeder.
        $role->permissions()->attach(Permission::firstWhere('key', 'ref-lokasi'));
        Role::forgetCache($role->id);

        $this->get(route('ref-kota.index'))->assertOk();
    }

    public function test_form_sbp_memakai_daftar_kota_dari_referensi(): void
    {
        $this->loginSebagaiAdmin();
        RefKota::create(['nama' => 'Kota Contoh', 'kecamatan' => ['A'], 'urutan' => 9]);

        $this->get(route('sbp.create'))->assertOk()->assertSee('<option value="Kota Contoh"', false);
    }

    public function test_edit_sbp_mempertahankan_kota_lama_yang_tidak_ada_di_referensi(): void
    {
        $this->loginSebagaiAdmin();
        $this->buatDuaPetugas();
        RefSatuan::create(['nama_satuan' => 'KG']);
        $sbp = $this->buatSbp();
        $sbp->update(['kota_penindakan' => 'Kota Lama', 'kecamatan_penindakan' => 'Kecamatan Lama']);

        $this->get(route('sbp.edit', $sbp->id))
            ->assertOk()
            ->assertSee('<option value="Kota Lama" selected>', false)
            ->assertSee('"Kecamatan Lama"', false);
    }
}
