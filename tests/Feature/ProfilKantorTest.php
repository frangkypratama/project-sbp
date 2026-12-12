<?php

namespace Tests\Feature;

use App\Models\Lphp;
use App\Models\Lpt;
use App\Models\ProfilKantor;
use App\Models\Role;
use App\Models\Sbp;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Profil Kantor: identitas kantor dibaca dari database, bukan tertulis di kode,
 * sehingga kantor lain cukup mengubah isinya lewat halaman admin.
 */
class ProfilKantorTest extends TestCase
{
    private function dataValid(array $override = []): array
    {
        return array_merge([
            'nama_aplikasi' => 'P2 Contoh',
            'nama_kanwil' => 'Kantor Wilayah DJBC Contoh',
            'nama_kantor' => 'Kantor Pengawasan dan Pelayanan Bea dan Cukai Tipe Madya Pabean B Contoh',
            'nama_kantor_sedang' => 'KPPBC Tipe Madya Pabean B Contoh',
            'nama_kantor_singkat' => 'KPPBC TMP B Contoh',
            'alamat' => 'Jalan Contoh Nomor 1, Kota Contoh 12345',
            'telepon' => '(021) 111',
            'faksimile' => null,
            'laman' => 'www.beacukai.go.id',
            'kontak_layanan' => '1500225',
            'surel' => 'contoh@customs.go.id',
            'kota' => 'Kota Contoh',
            'kode_nomor_kantor' => 'KBC.9999',
            'kode_nomor_seksi' => 'KBC.999902',
            'jabatan_kepala_seksi' => 'Kepala Seksi Penindakan dan Penyidikan',
            'lokasi_tugas' => 'Pelabuhan Contoh',
            'lokasi_tugas_singkat' => 'Pelabuhan Contoh',
        ], $override);
    }

    public function test_nilai_awal_sama_dengan_kantor_banda_aceh(): void
    {
        $this->assertSame('Banda Aceh', kantor('kota'));
        $this->assertSame('SBP-12/KBC.0102/2026', Sbp::formatNomorSbp(12, 2026));
        $this->assertSame('BA-12/RIKSA/KBC.010202/2026', Sbp::buildNomorSet(12, 2026)['nomor_ba_riksa']);
        $this->assertSame('LPHP-12/KBC.010202/2026', Lphp::formatNomorLphp(12, 2026));
    }

    public function test_kop_kontak_melewati_isian_kosong(): void
    {
        $profil = new ProfilKantor(['telepon' => '(021) 1', 'surel' => 'a@b.go.id']);

        $this->assertSame('TELEPON (021) 1; SUREL a@b.go.id', $profil->kopKontak());
    }

    public function test_admin_bisa_membuka_dan_menyimpan_profil_kantor(): void
    {
        $this->loginSebagaiAdmin();

        $this->get(route('profil-kantor.edit'))->assertOk()->assertSee('Profil Kantor');

        $this->put(route('profil-kantor.update'), $this->dataValid())
            ->assertRedirect(route('profil-kantor.edit'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('profil_kantor', ['id' => 1, 'kota' => 'Kota Contoh', 'kode_nomor_kantor' => 'KBC.9999']);
        $this->assertSame('Kota Contoh', kantor('kota'), 'cache profil harus diperbarui setelah disimpan');
    }

    public function test_nomor_dokumen_baru_mengikuti_kode_kantor(): void
    {
        ProfilKantor::query()->find(1)->update(['kode_nomor_kantor' => 'KBC.9999', 'kode_nomor_seksi' => 'KBC.999902']);

        $this->assertSame('SBP-7/KBC.9999/2026', Sbp::formatNomorSbp(7, 2026));
        $this->assertSame('BA-7/TEGAH/KBC.999902/2026', Sbp::buildNomorSet(7, 2026)['nomor_ba_tegah']);
        $this->assertSame('LPHP-7/KBC.999902/2026', Lphp::formatNomorLphp(7, 2026));
    }

    public function test_kode_nomor_dengan_garis_miring_ditolak(): void
    {
        $this->loginSebagaiAdmin();

        $this->put(route('profil-kantor.update'), $this->dataValid(['kode_nomor_kantor' => 'KBC/01']))
            ->assertSessionHasErrors('kode_nomor_kantor');
    }

    public function test_isian_wajib_kosong_ditolak(): void
    {
        $this->loginSebagaiAdmin();

        $this->put(route('profil-kantor.update'), $this->dataValid(['nama_kantor' => '', 'kota' => '']))
            ->assertSessionHasErrors(['nama_kantor', 'kota']);
    }

    public function test_bukan_admin_tidak_bisa_membuka_profil_kantor(): void
    {
        $role = Role::create(['name' => 'operator', 'label' => 'Operator', 'is_admin' => false]);
        $this->actingAs(User::factory()->create(['role_id' => $role->id, 'nip' => '777777']));

        $this->get(route('profil-kantor.edit'))->assertForbidden();
        $this->put(route('profil-kantor.update'), $this->dataValid())->assertForbidden();
    }

    public function test_unggah_dan_hapus_logo(): void
    {
        Storage::fake(ProfilKantor::LOGO_DISK);
        $this->loginSebagaiAdmin();

        $this->put(route('profil-kantor.update'), $this->dataValid([
            'logo' => UploadedFile::fake()->image('logo.png', 64, 64),
        ]))->assertSessionHasNoErrors();

        $path = ProfilKantor::query()->find(1)->logo_path;
        $this->assertNotNull($path);
        Storage::disk(ProfilKantor::LOGO_DISK)->assertExists($path);
        $this->get(route('profil-kantor.logo'))->assertOk();

        $this->put(route('profil-kantor.update'), $this->dataValid(['hapus_logo' => '1']))->assertSessionHasNoErrors();

        $this->assertNull(ProfilKantor::query()->find(1)->logo_path);
        Storage::disk(ProfilKantor::LOGO_DISK)->assertMissing($path);
    }

    public function test_logo_bawaan_bisa_diakses_tanpa_login(): void
    {
        $this->get(route('profil-kantor.logo'))->assertRedirect(asset(ProfilKantor::LOGO_BAWAAN));
    }

    public function test_laporan_wa_memakai_profil_kantor(): void
    {
        $this->loginSebagaiAdmin();
        ProfilKantor::query()->find(1)->update([
            'lokasi_tugas_singkat' => 'Pelabuhan Contoh',
            'nama_kantor_singkat' => 'KPPBC TMP B Contoh',
        ]);
        $sbp = $this->buatSbp(3);
        $lpt = Lpt::create(['nomor_lpt' => 'LPT-3/KBC.0102/2026', 'nomor_lpt_int' => 3, 'tanggal_lpt' => '2026-01-10', 'jenis_lpt' => 'bandara', 'sbp_id' => $sbp->id]);

        $this->get(route('lpt.laporan-wa', $lpt->id))
            ->assertOk()
            ->assertSee('Penindakan Pelabuhan Contoh', false)
            ->assertSee('dibawa ke KPPBC TMP B Contoh', false);
    }

    public function test_laporan_wa_tidak_mengubah_tanda_kutip_menjadi_entitas_html(): void
    {
        $this->loginSebagaiAdmin();
        $sbp = $this->buatSbp(4);
        $sbp->update(['uraian_barang' => 'Rokok merek "XYZ" & <liquid>']);
        $lpt = Lpt::create(['nomor_lpt' => 'LPT-4/KBC.0102/2026', 'nomor_lpt_int' => 4, 'tanggal_lpt' => '2026-01-10', 'jenis_lpt' => 'bandara', 'sbp_id' => $sbp->id]);

        $response = $this->get(route('lpt.laporan-wa', $lpt->id));

        $response->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('Barang : Rokok merek "XYZ" & <liquid>', $response->getContent());
        $this->assertStringNotContainsString('&quot;', $response->getContent());
    }
}
