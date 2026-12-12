<?php

namespace Tests\Feature;

use App\Models\PemeriksaanBadan;
use App\Models\Petugas;
use Tests\TestCase;

class PemeriksaanBadanTest extends TestCase
{
    private Petugas $petugas1;

    private Petugas $petugas2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->loginSebagaiAdmin();
        [$this->petugas1, $this->petugas2] = $this->buatDuaPetugas();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'no_ba_riksa' => 'BA-1/Badan/KBC.010202/2026',
            'tgl_ba_riksa' => '2026-01-10',
            'nama' => 'Pelaku Uji',
            'jenis_identitas' => 'KTP',
            'no_identitas' => '12345',
            'tempat_lahir' => 'Banda Aceh',
            'tanggal_lahir' => '1990-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'kewarganegaraan' => 'Indonesia',
            'alamat_pada_identitas' => 'Alamat Uji',
            'alamat_tinggal' => 'Alamat Tinggal Uji',
            'datang_dari' => 'Jakarta',
            'tujuan_ke' => 'Banda Aceh',
            'lokasi_pemeriksaan' => 'Bandara',
            'jenis_pemeriksaan' => 'Tidak Membuka Pakaian',
            'hasil_pemeriksaan' => 'Tidak ditemukan barang terlarang',
            'id_petugas_1' => $this->petugas1->id,
        ], $overrides);
    }

    private function buatPemeriksaanBadan(): PemeriksaanBadan
    {
        return PemeriksaanBadan::create(array_merge($this->payload(), [
            'id_petugas_2' => $this->petugas2->id,
        ]));
    }

    /** Halaman index harus render tanpa error. */
    public function test_index_pemeriksaan_badan_render_ok(): void
    {
        $this->buatPemeriksaanBadan();

        $response = $this->get(route('pemeriksaan-badan.index'));

        $response->assertOk();
    }

    /** Halaman create harus render tanpa error (menangkap error compile Blade seperti kasus 500 sebelumnya). */
    public function test_create_pemeriksaan_badan_render_ok(): void
    {
        $response = $this->get(route('pemeriksaan-badan.create'));

        $response->assertOk();
        $response->assertSee('Nama Lengkap');
    }

    /** Halaman edit harus render tanpa error dengan data terisi dari record asli. */
    public function test_edit_pemeriksaan_badan_render_ok(): void
    {
        $pemeriksaanBadan = $this->buatPemeriksaanBadan();

        $response = $this->get(route('pemeriksaan-badan.edit', $pemeriksaanBadan->id));

        $response->assertOk();
        $response->assertSee($pemeriksaanBadan->nama);
    }

    /** Submit data lengkap & valid harus berhasil tersimpan. */
    public function test_store_pemeriksaan_badan_dengan_data_valid_berhasil(): void
    {
        $response = $this->post(route('pemeriksaan-badan.store'), $this->payload());

        $response->assertRedirect(route('pemeriksaan-badan.index'));
        $this->assertDatabaseCount('pemeriksaan_badan', 1);
        $this->assertDatabaseHas('pemeriksaan_badan', ['nama' => 'Pelaku Uji']);
    }

    /** Submit data kosong harus ditolak validasi dengan pesan Indonesia, bukan error 500. */
    public function test_store_pemeriksaan_badan_dengan_data_kosong_ditolak_validasi(): void
    {
        $response = $this->post(route('pemeriksaan-badan.store'), []);

        $response->assertSessionHasErrors(['no_ba_riksa', 'tgl_ba_riksa', 'nama', 'id_petugas_1']);
        $this->assertDatabaseCount('pemeriksaan_badan', 0);
    }

    /** Update data lengkap & valid harus berhasil. */
    public function test_update_pemeriksaan_badan_dengan_data_valid_berhasil(): void
    {
        $pemeriksaanBadan = $this->buatPemeriksaanBadan();

        $response = $this->put(
            route('pemeriksaan-badan.update', $pemeriksaanBadan->id),
            $this->payload(['nama' => 'Nama Diperbarui', 'id_petugas_2' => $this->petugas2->id])
        );

        $response->assertRedirect(route('pemeriksaan-badan.index'));
        $this->assertDatabaseHas('pemeriksaan_badan', ['id' => $pemeriksaanBadan->id, 'nama' => 'Nama Diperbarui']);
    }
}
