<?php

namespace Tests\Feature;

use App\Models\Petugas;
use App\Models\RefJenisBarang;
use App\Models\RefPelanggaran;
use App\Models\RefSatuan;
use App\Models\RefTarifCukai;
use App\Models\SuratPerintah;
use Tests\TestCase;

/**
 * Smoke test untuk modul referensi (master data) yang CRUD-nya berbasis
 * index + modal (bukan halaman create/edit terpisah): Petugas, Referensi
 * Pelanggaran, Satuan, Jenis Barang, Tarif Cukai, dan Surat Perintah.
 */
class ReferensiCrudTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->loginSebagaiAdmin();
    }

    // ─────────────────────────── Petugas ───────────────────────────

    public function test_index_petugas_render_ok(): void
    {
        Petugas::create(['nama' => 'Petugas Uji', 'nip' => '111111', 'pangkat' => 'Pangkat', 'golongan' => 'III/a', 'jabatan' => 'Jabatan']);

        $this->get(route('petugas.index'))->assertOk();
    }

    public function test_store_petugas_dengan_data_valid_berhasil(): void
    {
        $response = $this->post(route('petugas.store'), [
            'nama' => 'Petugas Baru',
            'nip' => '222222',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('petugas', ['nama' => 'Petugas Baru']);
    }

    public function test_update_petugas_dengan_data_valid_berhasil(): void
    {
        $petugas = Petugas::create(['nama' => 'Petugas Lama', 'nip' => '333333', 'pangkat' => 'Pangkat', 'golongan' => 'III/a', 'jabatan' => 'Jabatan']);

        $response = $this->put(route('petugas.update', $petugas->id), [
            'nama' => 'Petugas Diperbarui',
            'nip' => $petugas->nip,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('petugas', ['id' => $petugas->id, 'nama' => 'Petugas Diperbarui']);
    }

    // ─────────────────────────── Ref Pelanggaran ───────────────────────────

    public function test_index_ref_pelanggaran_render_ok(): void
    {
        RefPelanggaran::create(['pelanggaran' => 'Pelanggaran Uji']);

        $this->get(route('ref-pelanggaran.index'))->assertOk();
    }

    /** Rute edit mengembalikan view index yang sama (pre-filled modal) — harus tetap render tanpa error. */
    public function test_edit_ref_pelanggaran_render_ok(): void
    {
        $item = RefPelanggaran::create(['pelanggaran' => 'Pelanggaran Uji']);

        $response = $this->get(route('ref-pelanggaran.edit', $item->id));

        $response->assertOk();
        $response->assertSee('Pelanggaran Uji');
    }

    public function test_store_ref_pelanggaran_dengan_data_valid_berhasil(): void
    {
        $response = $this->post(route('ref-pelanggaran.store'), ['pelanggaran' => 'Pelanggaran Baru']);

        $response->assertRedirect(route('ref-pelanggaran.index'));
        $this->assertDatabaseHas('ref_pelanggaran', ['pelanggaran' => 'Pelanggaran Baru']);
    }

    // ─────────────────────────── Ref Satuan ───────────────────────────

    public function test_index_ref_satuan_render_ok(): void
    {
        RefSatuan::create(['nama_satuan' => 'KG']);

        $this->get(route('ref-satuan.index'))->assertOk();
    }

    public function test_edit_ref_satuan_render_ok(): void
    {
        $item = RefSatuan::create(['nama_satuan' => 'KG']);

        $response = $this->get(route('ref-satuan.edit', $item->id));

        $response->assertOk();
        $response->assertSee('KG');
    }

    public function test_store_ref_satuan_dengan_data_valid_berhasil(): void
    {
        $response = $this->post(route('ref-satuan.store'), ['nama_satuan' => 'Botol']);

        $response->assertRedirect(route('ref-satuan.index'));
        $this->assertDatabaseHas('ref_satuan', ['nama_satuan' => 'Botol']);
    }

    // ─────────────────────────── Ref Jenis Barang ───────────────────────────

    public function test_index_ref_jenis_barang_render_ok(): void
    {
        $satuan = RefSatuan::create(['nama_satuan' => 'KG']);
        RefJenisBarang::create(['nomor_urut' => 1, 'nama_barang' => 'Barang Uji', 'id_satuan_default' => $satuan->id]);

        $this->get(route('ref-jenis-barang.index'))->assertOk();
    }

    public function test_store_ref_jenis_barang_dengan_data_valid_berhasil(): void
    {
        $satuan = RefSatuan::create(['nama_satuan' => 'KG']);

        $response = $this->post(route('ref-jenis-barang.store'), [
            'nama_barang' => 'Barang Baru',
            'id_satuan_default' => $satuan->id,
        ]);

        $response->assertRedirect(route('ref-jenis-barang.index'));
        $this->assertDatabaseHas('ref_jenis_barang', ['nama_barang' => 'Barang Baru']);
    }

    // ─────────────────────────── Ref Tarif Cukai ───────────────────────────

    public function test_index_ref_tarif_cukai_render_ok(): void
    {
        RefTarifCukai::create(['jenis' => 'SKM', 'golongan' => 'I', 'hje_min' => 1000, 'hje_max' => 2000, 'tarif' => 500]);

        $this->get(route('ref-tarif-cukai.index'))->assertOk();
    }

    public function test_store_ref_tarif_cukai_dengan_data_valid_berhasil(): void
    {
        $response = $this->post(route('ref-tarif-cukai.store'), [
            'jenis' => 'SPM',
            'golongan' => 'I',
            'hje_min' => 1000,
            'hje_max' => 2000,
            'tarif' => 500,
        ]);

        $response->assertRedirect(route('ref-tarif-cukai.index'));
        $this->assertDatabaseHas('ref_tarif_cukai', ['jenis' => 'SPM']);
    }

    // ─────────────────────────── Surat Perintah ───────────────────────────

    public function test_index_surat_perintah_render_ok(): void
    {
        SuratPerintah::create(['nomor_prin' => 'PRIN-1', 'tanggal_prin' => '2026-01-01']);

        $this->get(route('surat-perintah.index'))->assertOk();
    }

    public function test_store_surat_perintah_dengan_data_valid_berhasil(): void
    {
        $response = $this->post(route('surat-perintah.store'), [
            'nomor_prin' => 'PRIN-2',
            'tanggal_prin' => '2026-01-02',
        ]);

        $response->assertRedirect(route('surat-perintah.index'));
        $this->assertDatabaseHas('surat_perintah', ['nomor_prin' => 'PRIN-2']);
    }
}
