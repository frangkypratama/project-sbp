<?php

namespace Tests\Feature;

use App\Models\Petugas;
use App\Models\RefSatuan;
use Tests\TestCase;

/**
 * Smoke test khusus render halaman SBP (index/create/edit) — logika bisnis
 * store (termasuk race condition nomor) sudah dicakup SbpRaceConditionTest.
 * Dipisah supaya error render seperti "Undefined constant" akibat atribut
 * HTML yang salah tempat ketahuan otomatis, bukan cuma lewat tes manual.
 */
class SbpViewRenderTest extends TestCase
{
    private Petugas $petugas1;

    private Petugas $petugas2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->loginSebagaiAdmin();
        [$this->petugas1, $this->petugas2] = $this->buatDuaPetugas();

        RefSatuan::create(['nama_satuan' => 'KG']);
    }

    public function test_index_sbp_render_ok(): void
    {
        $this->buatSbp();

        $response = $this->get(route('sbp.index'));

        $response->assertOk();
    }

    /** Halaman create SBP (form utama + modal BAST + modal BA Musnah) harus render tanpa error. */
    public function test_create_sbp_render_ok(): void
    {
        $response = $this->get(route('sbp.create'));

        $response->assertOk();
        $response->assertSee('Nomor SBP');
        $response->assertSee('Input Berita Acara Serah Terima');
        $response->assertSee('Tambahkan Saksi/Kuasa');
    }

    /**
     * Modal ada di dalam <form id="sbpForm">. Field `required` yang kosong di modal tersembunyi
     * akan diblokir browser ("invalid form control is not focusable") dan form tak bisa submit.
     */
    public function test_create_sbp_modal_tidak_punya_field_required_native(): void
    {
        $html = $this->get(route('sbp.create'))->getContent();

        foreach (['modal_nomor_bast', 'modal_dalam_rangka', 'modal_saksi_nama', 'modal_saksi_jenis_kelamin'] as $id) {
            $this->assertMatchesRegularExpression('/id="'.$id.'"(?:(?!>).)*>/s', $html);
            $this->assertDoesNotMatchRegularExpression('/id="'.$id.'"[^>]*\srequired[\s>]/', $html, "$id tidak boleh required");
        }
    }

    /** Halaman edit SBP harus render tanpa error dengan data terisi dari record asli. */
    public function test_edit_sbp_render_ok(): void
    {
        $sbp = $this->buatSbp();

        $response = $this->get(route('sbp.edit', $sbp->id));

        $response->assertOk();
        $response->assertSee($sbp->nama_pelaku);
    }

    /** Edit SBP yang sudah punya BAST harus tetap render tanpa error (cek field terisi dari relasi bast). */
    public function test_edit_sbp_dengan_bast_render_ok(): void
    {
        $sbp = $this->buatSbp();
        $sbp->bast()->create([
            'nomor_bast' => 'BAST-1/KBC.010202/2026',
            'tanggal_bast' => '2026-01-11',
            'petugas_eksternal' => 'Petugas Eksternal',
            'nip_nrp_petugas_eksternal' => '12345',
            'instansi_eksternal' => 'Instansi Uji',
            'dalam_rangka' => 'Serah terima uji',
        ]);

        $response = $this->get(route('sbp.edit', $sbp->id));

        $response->assertOk();
        $response->assertSee('BAST-1/KBC.010202/2026');
    }

    /** Edit SBP yang sudah punya saksi harus menampilkan daftar saksi dari database. */
    public function test_edit_sbp_dengan_saksi_render_ok(): void
    {
        $sbp = $this->buatSbp();
        $sbp->saksi()->create([
            'nama' => 'Saksi Uji Edit',
            'jenis_identitas' => 'KTP',
            'nomor_identitas' => '123',
            'jenis_kelamin' => 'Laki-laki',
            'status' => 'Saksi',
            'tanggal_lahir' => '1990-05-17',
        ]);

        $response = $this->get(route('sbp.edit', $sbp->id));

        $response->assertOk();
        $response->assertSee('Saksi Uji Edit');
        $response->assertSee('1990-05-17');
        // Edit SBP memakai tombol (seperti BAST), bukan switch seperti di halaman input.
        $response->assertSee('openSaksiModalBtn', false);
        $response->assertDontSee('id="flag_saksi"', false);
    }

    /** Template cetak SBP menampilkan saksi/kuasa di bawah nama pelaku, dan PDF-nya tetap bisa dibuat. */
    public function test_cetak_sbp_menampilkan_saksi_di_bawah_pelaku(): void
    {
        $sbp = $this->buatSbp();
        foreach (['Saksi Cetak Satu' => 'Saksi', 'Kuasa Cetak Dua' => 'Kuasa'] as $nama => $status) {
            $sbp->saksi()->create([
                'nama' => $nama,
                'jenis_identitas' => 'KTP',
                'nomor_identitas' => '321',
                'jenis_kelamin' => 'Laki-laki',
                'status' => $status,
            ]);
        }

        $html = view('templatecetak.template-sbp', ['sbp' => $sbp->load(['petugas1', 'petugas2', 'saksi'])])->render();

        $this->assertStringContainsString('Saksi Cetak Satu', $html);
        $this->assertStringContainsString('Kuasa,', $html);
        $this->assertLessThan(strpos($html, 'Saksi Cetak Satu'), strpos($html, $sbp->nama_pelaku));

        $this->get(route('sbp.pdf', $sbp->id))->assertOk();
    }
}
